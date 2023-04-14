<?php

namespace App\Mail\MessageChannel;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SubscriptionFailureMail extends Mailable
{
    use Queueable, SerializesModels;
    public $data;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $provider = ucwords($this->data['provider']);
        $group_name = $this->data['group_name'];

        $end_to_date = Carbon::parse($this->data['subscription_end_date']);
        $subscription_end_date = date_format($end_to_date, "l, F d Y");
        $user_removal_date = date_format($end_to_date->addDays(config('messageChannels.user.channel_removal')), "l, F d Y");
        $failure_message = "Your subscription to the $provider community with name $group_name  ends on $subscription_end_date due to failure with your preferred payment method. You would be kicked out on $user_removal_date. Please update your subscription methods to continue participating in the group";
        Log::info($failure_message);
        return $this->view('emails.user.messageChannels.subscription')->with([
            'message_content' => $failure_message,
        ])->subject("AutoRenew Subscription Failed");
    }
}
