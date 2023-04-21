<?php

namespace App\Mail\MessageChannel;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ChannelDeleteMail extends Mailable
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
        $group_name = ucwords($this->data['group_name'], ' ');
        $termination_message = "Your subscription to the $provider community with name: $group_name has been terminated because the community has been CLOSED!. You can visit Flok to subscribe to other communities . ";
        Log::info($termination_message);
        return $this->view('emails.user.messageChannels.subscription')->with([
            'message_content' => $termination_message,
        ])->subject("$provider group Deleted!");
    }
}
