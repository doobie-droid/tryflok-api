<?php

namespace App\Queries\Users;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\Users\Queries\ShowUserQueryDTO;
use App\Models;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class ShowUserQuery implements QueryInterface {
    public static function execute(DTOInterface $dto): Builder
    {
        if (! ($dto instanceof ShowUserQueryDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', ShowUserQueryDTO::class, get_class($dto)));
        }
        $user_id = $dto->user_id;

        $user = Models\User::with('roles', 'profile_picture')
        ->withCount('digiversesCreated')
        ->with([
            'followers' => function ($query) use ($user_id) {
                $query->where('users.id', $user_id);
            },
            'following' => function ($query) use ($user_id) {
                $query->where('users.id', $user_id);
            },
        ])
        ->with('tags')
        ->withCount('followers', 'following')->where('id', $user->id)->first();

        return $user;
    }
}