<?php

namespace App\Jobs\MessageChannels;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\MessageChannel\TelegramInviteLinkMail;
use Illuminate\Support\Str;
use App\Constants\Constants;
use App\Services\MessageChannels\Telegram\TelegramService as Telegram;

class MessageChannelSubscription implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $data;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        foreach ($this->data['items'] as $item) {
            $flok_user_id = '';
            if ($this->data['provider'] == 'wallet') {
                $flok_user_id = $data['flok_user']->id;
            }

            $price = Price::where('id', $item['price_id'])->first();
            if (is_null($price)) {
                //in case model was deleted
                Log::error('Could not complete the transaction because price has been deleted or invalid id supplied');
                Log::error($item);
                continue;
            }

            $amount = $price->amount;
            $fee = 0;
            if ($this->data['fee'] > 0) {
                $fee = bcmul(bcdiv($amount, $this->data['amount'], 6), $this->data['fee'], 6);
            } 

            $payment = Models\Payment::create([
                'payee_id' => $this->data['message_channel']->user_id,
                'amount' => $this->data['amount'],
                'payment_processor_fee' => $fee,
                'provider' => $this->data['provider'],
                'provider_id' => $this->data['provider_id'],
                'payer_email' => $this->data['email'],
                'paymentable_id' => $this->data['message_channel']->id,
                'paymentable_type' => 'message_channel'
            ]);

            $platform_charge = Constants::NORMAL_CREATOR_CHARGE;
            if ($this->data['message_channel']->owner->user_charge_type === 'non-profit') {
                $platform_charge = Constants::NON_PROFIT_CREATOR_CHARGE;
            }
            $platform_share = bcmul($amount, $platform_charge, 6);
            $creator_share = bcmul($amount, 1 - $platform_charge, 6);
                $benefactorUser = Models\Revenue::create([
                    'user_id' => $this->data['message_channel']->user_id,
                    'revenueable_type' => 'message_channel',
                    'revenueable_id' => $data['message_channel']->id,
                    'amount' => $amount,
                    'payment_processor_fee' => 0,
                    'platform_share' => $platform_share,
                    'benefactor_share' => bcdiv(bcmul($creator_share, $benefactor->share, 6), 100, 6),
                    'referral_bonus' => 0,
                    'revenue_from' => 'message channel subscription',
                ]);
            
            $channel_member = Models\MessageChannelMember::create([
                'message_channel_id' => $data['message_channel']->id,
                'channel_user_id' => $data['channel_user_id'],
                'flok_user_id' => $flok_user_id,
                'phone' => $data['phone_number'],
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            $start = now();
            $cloneOfStart = clone $start;
            $end = $cloneOfStart->add('month');

            $channel_subscription = Models\MessageChannelMemberSubscription::create([
                'message_channel_id' => $data['message_channel']->id,
                'channel_user_id' => $data['channel_user_id'],
                'flok_user_id' => $flok_user_id,
                'price' => $amount,
                'provider' => $data['provider'],
                'email' => $data['email'],
                'start' => $start,
                'end' => $end,
            ]);

            if($data['auto_renew'] == 'yes') {
                $channel_subscription->card_token = $data['card_token'];
                $channel_subscription->customer_id = $data['customer_id'];
                $channel_subscription->auto_renew = 1;
                $channel_subscription->save();
            }

            //create an invite link
            if ($data['channel_provider'] == 'telegram') {
                $telegram = new Telegram;
                $resp = $telegram->createChatInviteLink($data['message_channel']->group_channel_id, 1); //this limits members that can join group to 1, and there is no need to accept
                if ($resp->ok == true) {
                    $invite_link = $resp->result->invite_link;
                    Mail::to($data['email'])->send(new TelegramInviteLinkMail([
                        'invite_link' => $invite_link,
                        'name' => $data['name'],
                    ]));
                }
            }  
        }      
    }

    public function failed(\Throwable $exception)
    {
        Log::error($exception);
    }
}
