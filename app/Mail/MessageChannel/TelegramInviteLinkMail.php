<?php

namespace App\Mail\MessageChannel;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TelegramInviteLinkMail extends Mailable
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
        $invite_message = "Please follow this link to join the telegram group you purchased on Flok";
        return $this->view('emails.user.messageChannels.telegram-invite-link')->with([
            'invite_link' => $this->data['invite_link'],
            'name' => $this->data['name'],
            'invite_message' => $invite_message,
        ])->subject('Telegram Invite Link');
    }
}
