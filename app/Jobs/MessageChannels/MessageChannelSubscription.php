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
use App\Mail\MessageChannel\InviteLinkMail;
use Illuminate\Support\Str;
use App\Constants\Constants;
use App\Services\MessageChannels\Discord\Service as Discord;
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
                $flok_user_id = $this->data['flok_user']->id;
            }

            $price = Models\Price::where('id', $item['price_id'])->first();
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
            foreach ($this->data['message_channel']->benefactors as $benefactor) {
                $benefactorUser = Models\Revenue::create([
                    'user_id' => $this->data['message_channel']->user_id,
                    'revenueable_type' => 'message_channel',
                    'revenueable_id' => $this->data['message_channel']->id,
                    'amount' => $amount,
                    'payment_processor_fee' => 0,
                    'platform_share' => $platform_share,
                    'benefactor_share' => bcdiv(bcmul($creator_share, $benefactor->share, 6), 100, 6),
                    'referral_bonus' => 0,
                    'revenue_from' => 'message channel subscription',
                ]);
            }
            $channel_member = $this->data['message_channel']->members()
                ->where('message_channel_id', $this->data['message_channel']->id)
                ->where('channel_user_id', $this->data['channel_user_id'])
                ->where('is_active', 1)
                ->first();

            if (is_null($channel_member)) {
                $channel_member = Models\MessageChannelMember::create([
                    'message_channel_id' => $this->data['message_channel']->id,
                    'channel_user_id' => $this->data['channel_user_id'],
                    'flok_user_id' => $flok_user_id,
                    'phone' => $this->data['phone_number'],
                    'name' => $this->data['name'],
                    'email' => $this->data['email'],
                ]);
            }

            $start = now();
            $cloneOfStart = clone $start;
            $end = $cloneOfStart->add($price->interval_amount, 'month');

            $channel_subscription = Models\MessageChannelMemberSubscription::where('message_channel_id', $this->data['message_channel']->id)
                ->where('channel_user_id', $this->data['channel_user_id'])
                ->where('status', 'active')
                ->first();

            if (is_null($channel_subscription)) {
                $channel_subscription = Models\MessageChannelMemberSubscription::create([
                    'message_channel_id' => $this->data['message_channel']->id,
                    'channel_user_id' => $this->data['channel_user_id'],
                    'flok_user_id' => $flok_user_id,
                    'amount' => $amount,
                    'provider' => $this->data['provider'],
                    'email' => $this->data['email'],
                    'start' => $start,
                    'end' => $end,
                ]);

                if ($this->data['auto_renew'] == 'yes') {
                    $channel_subscription->card_token = $this->data['card_token'];
                    $channel_subscription->customer_id = $this->data['customer_id'];
                    $channel_subscription->auto_renew = 1;
                    $channel_subscription->save();
                }
            }
            //create an invite link
            switch ($this->data['channel_provider']) {
                case 'telegram':
                    $telegram = new Telegram;
                    $resp = $telegram->createInviteLink($this->data['message_channel']->group_channel_id); //this limits members that can join group to 1, and there is no need to accept
                    $invite_link = $resp->result->invite_link;
                    break;
                case 'discord':
                    $discord = new Discord;
                    $channels = $discord->getAllChannels($this->data['message_channel']->group_channel_id);
                    Log::info('all channels');
                    Log::info($channels);
                    $text_channel_code = 0;
                    $highest_priority_channel = 0;
                    $main_channel_id = null;
                    foreach ($channels as $channel) {
                        Log::info('channel');
                        Log::info(json_encode($channel));
                        if (($channel->type == $text_channel_code) && ($channel->position == $highest_priority_channel)) {
                            $main_channel_id = $channel->id;
                            break;
                        }
                    }
                    Log::info('main_channel_id');
                    Log::info($main_channel_id);
                    $resp = $discord->createInviteLink($main_channel_id);
                    $resp->ok = true;
                    $invite_link = "https://discord.gg/{$resp->code}";
                    break;
                default:
                    Log::info('Invalid Provider');
                    break;
            }

            if ($resp->ok == true) {
                Mail::to($this->data['email'])->send(new InviteLinkMail([
                    'invite_link' => $invite_link,
                    'name' => $this->data['name'],
                    'provider' => $this->data['channel_provider']
                ]));
            }

            Log::info("message channel subscription completed successfully");
        }
    }

    public function failed(\Throwable $exception)
    {
        Log::error($exception);
    }
}
