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

class AddMembersToChannel implements ShouldQueue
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
            foreach($datas as $channelMember) 
            {
                $channel = MessageChannel::where('id', $channelMember->message_channel_id)->first();
                switch ($channel->provider) {
                    case 'telegram':
                        $telegram = new Telegram;
                        $resp = $telegram->approveChatJoinRequest($channel->group_channel_id, $channelMember->channel_user_id);
                        if ($resp->ok == true)
                            {   
                                $channel_member = $channelMember->is_added_to_channel = 1;
                                $channel_member->save();
                                Log::info('Member added to group successfully');        
                            }
                        break;
                    case 'whatsapp':
                                  
                    case 'discord':
                       
                        break;
                    default:
                        Log::info('Invalid provider');
                        continue 2;
                }
            }
        } catch (\Exception $exception) {
            Log::error($exception);
        }
    }
}
