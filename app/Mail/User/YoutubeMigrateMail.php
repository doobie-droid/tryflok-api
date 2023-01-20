<?php

namespace App\Mail\User;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class YoutubeMigrateMail extends Mailable
{
    use Queueable, SerializesModels;
    public $user;
    public $message;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->user = $data['user'];
        $this->message = $data['message'];
        $this->subject = $data['subject'] ? $data['subject'] : 'Youtube migrate failed!';
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.user.content.youtube-migrate-unsuccessful')->with([
            'user' => $this->user,
            'failure_message' => $this->message,
        ])->subject($this->subject);
    }
}
