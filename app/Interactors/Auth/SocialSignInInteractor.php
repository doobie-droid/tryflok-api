<?php

namespace App\Interactors\Auth;

use App\Interactors\InteractorInterface;
use App\DTOs\Auth\Requests\SocialSignInDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Constants\Roles;
use App\Events\User\ConfirmEmail as ConfirmEmailEvent;
use Tymon\JWTAuth\Facades\JWTAuth;

class SocialSignInInteractor implements InteractorInterface {
    public static function execute(DTOInterface $dto): mixed
    {
        if (! ($dto instanceof SocialSignInDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', SocialSignInDTO::class, get_class($dto)));
        }

        //check if user exists
        $user = Models\User::where('email', $dto->email)->first();
        if (is_null($user)) {
            $username = preg_replace("/[^a-zA-Z0-9]+/", "", $dto->name) . "_" . date('Ymd');
            $user = Models\User::create([
                'name' => $dto->name,
                'email' => $dto->email,
                'username' => $username,
                'password' => Hash::make(Str::random(8)),
                'public_id' => uniqid(rand()),
                'email_token' => Str::random(16),
                'referral_id' => strtoupper(Str::random(6)) . '-' . date('Ymd'),
                'phone_number' => isset($dto->phone_number) ? $dto->phone_number : null,
            ]);
            event(new ConfirmEmailEvent($user));
            $user->assignRole(Roles::USER);
            $user->wallet()->create([]);

            if (! is_null($dto->referral_id)) {
                $referrer = Models\User::where('referral_id', $dto->referral_id)->orWhere('username', $dto->referral_id)->first();
                if (! is_null($referrer)) {
                    $user->referrer_id = $referrer->id;
                    $user->save();
                }
            }
        }

        if (is_null($user->wallet()->first())) {
            $user->wallet()->create([]);
        }

        if (! is_null($dto->firebase_token)) {
            $firebase_token = $user->notificationTokens()->where('token', $dto->firebase_token)->first();
            if (is_null($firebase_token)) {
                $user->notificationTokens()->create([
                    'token' => $dto->firebase_token,
                ]);
            }
        }

        $token = JWTAuth::fromUser($user);
        
        return ['user' => $user, 'token' => $token];
    }
}