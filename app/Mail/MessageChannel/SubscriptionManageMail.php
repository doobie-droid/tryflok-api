<?php

namespace App\Mail\MessageChannel;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;


class SubscriptionManageMail extends Mailable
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
        if ($this->data['auto_renew'] == 1) {
            $invite_message = "Your subscription to the {$provider} group would be renewed in the next 3 days. Ignore this mail to retain subscription or click on the link below to cancel subscription ";
        } else {
            $invite_message = "Your subscription to the {$provider} group you purchased on Flok would end in the next 3 days.If you would like your account to auto-renew in the future, click on the link below.";
        }
        return $this->view('emails.user.messageChannels.invite-link')->with([
            'invite_link' => $this->data['invite_link'],
            'name' => $this->data['name'],
            'invite_message' => $invite_message,
        ])->subject("Auto Renewal of Subscription");
    }
}
