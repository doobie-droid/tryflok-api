<?php

namespace App\Mail\MessageChannel;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SubscriptionSuccessMail extends Mailable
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
        $success_message = "Your subscription to the $provider community with name: $group_name was successful. You can visit Flok to subscribe to more communities. Your subscription would end on $subscription_end_date . ";
        Log::info($success_message);
        return $this->view('emails.user.messageChannels.subscription')->with([
            'message_content' => $success_message,
        ])->subject("$provider subscription successful!");
    }
}
