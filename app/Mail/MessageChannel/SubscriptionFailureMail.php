<?php

namespace App\Mail\MessageChannel;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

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
        $user_removal_date = $this->data['user_removal_date'];
        $failure_message = "Your subscription to the $provider community with name $group_name would end soon due to failure with your preferred payment method. You would be kicked out on $user_removal_date. Please update your subscription methods to continue participating in the group";
        Log::info($failure_message);
        return $this->view('emails.user.messageChannels.subscription-failure')->with([
            'failure_message' => $failure_message,
        ])->subject("AutoRenew Subscription Failed");
    }
}
