<?php

namespace App\Interactors\Auth;

use App\Interactors\InteractorInterface;
use App\DTOs\Auth\Requests\LoginDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class LoginInteractor implements InteractorInterface {
    public static function execute(DTOInterface $dto): mixed
    {
        if (! ($dto instanceof LoginDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', LoginDTO::class, get_class($dto)));
        }

        // To Do: use single view relations instead of base relations
        $user = Models\User::where('id', Auth::user()->id)->eagerLoadBaseRelations()->first();

        self::setupNotificationToken($dto, $user);

        return $user;
    }

    private static function setupNotificationToken($dto, $user)
    {
        if (! is_null($dto->notification_token_provider)) {
            $token = $user->notificationTokens()->where('token', $dto->notification_token)->where('provider', $dto->notification_token_provider)->first();
            if (is_null($token)) {
                $user->notificationTokens()->create([
                    'token' => $dto->notification_token,
                    'provider' => $dto->notification_token_provider,
                ]);
            }
        }
    }
}