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
use App\Mail\MessageChannel\ChannelDeleteMail;
use Illuminate\Support\Facades\DB;


class MessageChannelDeletion implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $message_channel;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->message_channel = $data['message_channel'];
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {


        Models\MessageChannelMemberSubscription::where('message_channel_id', '=', $this->message_channel->id)->update(['status' => 'disabled', 'auto_renew' => 0]);

        $channel_members = Models\MessageChannelMember::where('message_channel_id', '=', $this->message_channel->id)->where('is_active', 1)->get();

        foreach ($channel_members as $channel_member) {

            Mail::to($channel_member->email)->send(new ChannelDeleteMail([
                'group_name' => $this->message_channel->group_name,
                'name' => $channel_member->name,
                'provider' => $this->message_channel->provider
            ]));
            $channel_member->is_active = 0;
            $channel_member->save();
        }
    }

    public function failed(\Throwable $exception)
    {
        Log::error($exception);
    }
}
