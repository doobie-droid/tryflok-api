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
            $datas = $this->data;
            foreach ($datas as $channelMemberSubscription) {
                $channel = MessageChannel::where('id', $channelMemberSubscription->message_channel_id)->first();
                $channel_member = MessageChannelMember::where('message_channel_id', $channelMemberSubscription->message_channel_id)
                    ->where('channel_user_id', $channelMemberSubscription->channel_user_id)
                    ->first();

                if ($channelMemberSubscription->end > now()) {
                    switch ($channel->provider) {
                        case 'telegram':
                            $telegram = new Telegram;
                            $resp = $telegram->kickChatMember($channel->group_channel_id, $channelMemberSubscription->channel_user_id);
                            if ($resp->ok == true) {
                                $channel_member = $channel_member->is_active = 0;
                                $channel_member->save();

                                $channel_member_subscription = $channelMemberSubscription->status = 'inactive';
                                $channel_member_subscription->save();

                                Log::info('Member removed from group successfully');
                            }
                            break;
                        case 'whatsapp':

                        case 'discord':
                            $discord = new Discord;
                            $resp = $discord->removeUserFromChannel($channel->group_channel_id, $channelMemberSubscription->channel_user_id);
                            if ($resp->status_code == 204) {
                                $channel_member->is_active = 0;
                                $channel_member->save();

                                $channelMemberSubscription->status = 'inactive';
                                $channelMemberSubscription->save();

                                Log::info('Member removed from group successfully');
                            }

                            break;
                        default:
                            Log::info('Invalid provider');
                            continue 2;
                    }
                }
            }
        } catch (\Exception $exception) {
            Log::error($exception);
        }
    }
}
