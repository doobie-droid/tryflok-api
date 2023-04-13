<?php

namespace App\Mail\MessageChannel;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InviteLinkMail extends Mailable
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
        $invite_message = "Please follow this link to join the {$provider} group you purchased on Flok. Note that this link can only be used once.";
        return $this->view('emails.user.messageChannels.invite-link')->with([
            'invite_link' => $this->data['invite_link'],
            'name' => $this->data['name'],
            'invite_message' => $invite_message,
        ])->subject("{$provider} Invite Link");
    }
}
