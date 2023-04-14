<?php

namespace App\Jobs\MessageChannels;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Services\MessageChannels\Telegram\TelegramService as Telegram;
use App\Models\MessageChannel;
use App\Services\MessageChannels\Discord\Service as Discord;
use App\Models;
use Illuminate\Support\Facades\Mail;
use App\Mail\MessageChannel\SubscriptionTerminationMail;

class RemoveMembersFromChannel implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    private $data;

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
        try {
            Log::info("processing job...");
            $datas = $this->data;
            foreach ($datas as $channelMemberSubscription) {
                $channel = MessageChannel::where('id', $channelMemberSubscription->message_channel_id)->first();
                $channel_member = Models\MessageChannelMember::where('message_channel_id', $channelMemberSubscription->message_channel_id)
                    ->where('channel_user_id', $channelMemberSubscription->channel_user_id)
                    ->first();

                $removeMember = false;
                switch ($channel->provider) {
                    case 'telegram':
                        $telegram = new Telegram;
                        $resp = $telegram->removeUserFromGroup($channel->group_channel_id, $channelMemberSubscription->channel_user_id);
                        if ($resp->ok == true) {
                            $removeMember = true;
                        }
                        break;
                    case 'whatsapp':

                    case 'discord':
                        $discord = new Discord;
                        $resp = $discord->removeUserFromGroup($channel->group_channel_id, $channelMemberSubscription->channel_user_id);
                        if ($resp->status_code == 204) {
                            $removeMember = true;
                        }
                        break;
                    default:
                        Log::info('Invalid provider');
                        continue 2;
                }
                if ($removeMember) {
                    $channel_member->is_active = 0;
                    $channel_member->save();

                    $channelMemberSubscription->status = 'inactive';
                    $channelMemberSubscription->save();

                    Mail::to($channelMemberSubscription->email)->send(new SubscriptionTerminationMail([
                        'group_name' => $channel->group_name,
                        'subscription_end_date' => $channelMemberSubscription->end,
                        'provider' => $channel->provider
                    ]));

                    Log::info('Member removed from group successfully');
                }
            }
            Log::info("job processed successfully");
        } catch (\Exception $exception) {
            Log::error($exception);
        }
    }
}
