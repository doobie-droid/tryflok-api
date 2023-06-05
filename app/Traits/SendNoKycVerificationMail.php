<?php

namespace App\Traits;

use Illuminate\Support\Facades\Mail;
use App\Mail\User\NoKycVerificationMail;

trait SendNoKycVerificationMail
{
    public function SendNoKycVerificationMail($user, $message, $subject)
    {
        Mail::to($user->email)->send(new NoKycVerificationMail([
            'user' => $user,
            'message' => $message,
            'subject' => $subject,
        ]));
    }
}