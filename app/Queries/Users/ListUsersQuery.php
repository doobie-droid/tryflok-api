<?php

namespace App\Queries\Users;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\Users\Requests\ListUsersDTO;
use App\Models;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use App\Constants\Roles;

class ListUsersQuery implements QueryInterface {
    public static function execute(DTOInterface $dto): Builder
    {
        if (! ($dto instanceof ListUsersDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', ListUsersDTO::class, get_class($dto)));
        }

        $users = Models\User::whereHas('roles', function (Builder $query) {
            $query->where('name', Roles::USER);
        });

        $keywords = explode(' ', $dto->keyword);
        $keywords = array_diff($keywords, ['']);

        if (! empty($keywords)) {
            $users = $users->where(function ($query) use ($keywords) {
                $query->where('name', 'LIKE', "%{$keywords[0]}%")
                ->orWhere('username', 'LIKE', "%{$keywords[0]}%");
                for ($i = 1; $i < count($keywords); $i++) {
                    $query->orWhere('name', 'LIKE', "%{$keywords[$i]}%")
                        ->orWhere('username', 'LIKE', "%{$keywords[$i]}%");
                }
            });
        }

        return $users;
    }
}