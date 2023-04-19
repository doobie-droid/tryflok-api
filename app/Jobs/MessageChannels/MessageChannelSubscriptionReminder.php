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
use App\Mail\MessageChannel\SubscriptionManageMail;
use Google\Service\Bigquery\Resource\Models as ResourceModels;

class MessageChannelSubscriptionReminder implements ShouldQueue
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
        Log::info('Reminder email has been sent');
        foreach ($this->data as $channelMemberSubscription) {
            $channel_member = Models\MessageChannelMember::where('message_channel_id', $channelMemberSubscription->message_channel_id)->where('channel_user_id', $channelMemberSubscription->channel_user_id)->first();

            Log::info($channel_member);

            if ($channelMemberSubscription->auto_renew == 1) {

                $invite_link = "https://tryflok.com/creator/dashboard?cancel=true";
            } else {
                $invite_link = "https://tryflok.com/creator/dashboard?autorenew=1";
            }
            Mail::to($channel_member->email)->send(new SubscriptionManageMail([
                'auto_renew' => $channelMemberSubscription->auto_renew,
                'invite_link' => $invite_link,
                'name' => $channel_member->name,
                'provider' => $channelMemberSubscription->provider
            ]));
        }
    }

    public function failed(\Throwable $exception)
    {
        Log::error($exception);
    }
}
