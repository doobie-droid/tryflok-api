<?php

namespace App\Interactors\Auth;

use App\Interactors\InteractorInterface;
use App\DTOs\Auth\Requests\RegisterDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Jobs\Users\SendEmailToReferrer as SendEmailToReferrerJob;
use App\Constants\Roles;
use App\Events\User\ConfirmEmail as ConfirmEmailEvent;
use Tymon\JWTAuth\Facades\JWTAuth;

class RegisterInteractor implements InteractorInterface {
    public static function execute(DTOInterface $dto): mixed
    {
        if (! ($dto instanceof RegisterDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', RegisterDTO::class, get_class($dto)));
        }

        $user = Models\User::create([
            'name' => $dto->name,
            'email' => $dto->email,
            'username' => $dto->username,
            'password' => Hash::make($dto->password),
            'public_id' => uniqid(rand()),
            'email_token' => Str::random(16) . 'YmdHis',
            'phone_number' => isset($dto->phone_number) ? $dto->phone_number : null,
            'referral_id' => strtoupper(Str::random(6)) . '-' . date('Ymd'),
        ]);

        if (! is_null($dto->referral_id)) {
            $referrer = Models\User::where('referral_id', $dto->referral_id)->orWhere('username', $dto->referral_id)->first();
            if (! is_null($referrer)) {
                $user->referrer_id = $referrer->id;
                $user->save();
                SendEmailToReferrerJob::dispatch([
                    'referrer' => $referrer,
                    'user' => $user,
                ]);
            }
        }

        if (! is_null($dto->firebase_token)) {
            $user->notificationTokens()->create([
                'token' => $dto->firebase_token,
            ]);
        }

        event(new ConfirmEmailEvent($user));
        $user->assignRole(Roles::USER);
        //add wallet
        $user->wallet()->create([]);
        $token = JWTAuth::fromUser($user);
        
        return ['user' => $user, 'token' => $token];
    }
}