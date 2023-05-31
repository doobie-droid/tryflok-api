<?php

namespace App\Traits;

use Illuminate\Support\Facades\Mail;
use App\Mail\User\NoKycVerificationMail;

trait SendNoKycVerificationMail
{
    public function SendNoKycVerificationMail($user)
    {
        $message = "An attempt was made to cashout your payouts but it failed because you have not verified your kyc. Cashout will continue as soon as you verify your kyc";
        $subject = "Failed Cashout Payout";
        Mail::to($user->email)->send(new NoKycVerificationMail([
            'user' => $user,
            'message' => $message,
            'subject' => $subject,
        ]));
    }
}