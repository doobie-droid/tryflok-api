<?php

namespace App\Interactors\Auth;

use App\Interactors\InteractorInterface;
use App\DTOs\Auth\Requests\ResetPasswordDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class ResetPasswordInteractor implements InteractorInterface {
    public static function execute(DTOInterface $dto): mixed
    {
        if (! ($dto instanceof ResetPasswordDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', ResetPasswordDTO::class, get_class($dto)));
        }

        $user = Models\User::with('roles', 'profile_picture', 'wallet', 'paymentAccounts', 'referrer')->where('password_token', $dto->token)->first();
        if ($user) {
            $user->password = Hash::make($dto->password);
            $user->password_token = null;
            $user->save();
            $token = JWTAuth::fromUser($user);
            if (! is_null($dto->firebase_token)) {
                $firebase_token = $user->notificationTokens()->where('token', $dto->firebase_token)->first();
                if (is_null($firebase_token)) {
                    $user->notificationTokens()->create([
                        'token' => $dto->firebase_token,
                    ]);
                }
            }
            $wallet = $user->wallet()->first();
            if (is_null($wallet)) {
                $user->wallet()->create([]);
            }
        } 
                
        return ['user' => $user, 'token' => $token];
    }
}