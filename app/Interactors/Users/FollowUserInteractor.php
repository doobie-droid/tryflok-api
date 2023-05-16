<?php

namespace App\Interactors\Users;

use App\Interactors\InteractorInterface;
use App\DTOs\Users\Queries\FollowUserQueryDTO;
use App\DTOs\DTOInterface;
use InvalidArgumentException;
use App\Jobs\Users\NotifyFollow as NotifyFollowJob;
use Illuminate\Support\Str;

class FollowUserInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof FollowUserQueryDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', FollowUserQueryDTO::class, get_class($dto)));
        }
        $dto->user->followers()->syncWithoutDetaching([
            $dto->follower->id => [
                'id' => Str::uuid(),
            ],
        ]);

        NotifyFollowJob::dispatch([
            'follower' => $dto->follower->id,
            'user' => $dto->user,
        ]);

        return $dto->user;
    }
}
