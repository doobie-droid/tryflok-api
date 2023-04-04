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
use Illuminate\Support\Str;
use App\Constants\Constants;
use App\Services\MessageChannels\Discord\Service as Discord;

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
        $payment = Models\Payment::create([
            'payee_id' => $this->data['message_channel']->user_id,
            'amount' => $this->data['amount'],
            'payment_processor_fee' => $this->data['fee'],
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
        $platform_share = bcmul($net_amount, $platform_charge, 6);
        $creator_share = bcmul($net_amount, 1 - $platform_charge, 6);
        $benefactorUser = Models\Revenue::create([
            'user_id' => $this->data['message_channel']->user_id,
            'revenueable_type' => 'message_channel',
            'revenueable_id' => $this->data['message_channel']->id,
            'amount' => $this->data['amount'],
            'payment_processor_fee' => 0,
            'platform_share' => $platform_share,
            'benefactor_share' => bcdiv(bcmul($creator_share, $benefactor->share, 6), 100, 6),
            'referral_bonus' => 0,
            'revenue_from' => 'message channel subscription',
        ]);

        $channel_member = Models\MessageChannelMember::create([
            'message_channel_id' => $this->data['message_channel']->id,
            'channel_user_id' => $this->data['channel_user_id'],
            'phone' => $this->data['phone_number'],
            'name' => $this->data['name'],
            'email' => $this->data['email'],
        ]);

        $start = now();
        $cloneOfStart = clone $start;
        $end = $cloneOfStart->add('month');

        $channel_subscription = Models\MessageChannelMemberSubscription::create([
            'message_channel_id' => $this->data['message_channel']->id,
            'channel_user_id' => $this->data['channel_user_id'],
            'price_id' => $this->data['amount_in_dollars'],
            'start' => $start,
            'end' => $end,
        ]);
        switch ($this->data['message_channel']) {
            case 'telegram':
                break;
            case 'discord':
                $discord = new Discord;

                $channels = $discord->getAllChannels($this->data['message_channel']->group_channel_id);
                $text_channel_code = 4;
                $highest_priority_channel = 0;
                foreach ($channels as $channel) {
                    if (($channel["type"] == $text_channel_code) && ($channel["position"] == $highest_priority_channel)) {
                        $main_channel_id = $channel->id;
                    }
                }

                $invite = $discord->createGroupInvite($main_channel_id);
                $invite_link = "https://discord.gg/{$invite}";


                $channel_member->is_added_to_channel = 1;
                $channel_member->save();


                //send invite via mail to user
                $email_message = "You have been invited to join the server, your invite link is {$invite_link}";


            default:
                Log::info('Invalid provider');
                continue;
        }

        //functionality to send email to user 
    }

    public function failed(\Throwable $exception)
    {
        Log::error($exception);
    }
}
