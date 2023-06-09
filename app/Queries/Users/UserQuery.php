<?php

namespace App\Queries\Users;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\Users\Queries\UserQueryDTO;
use App\Models;
use App\Enums;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class UserQuery implements QueryInterface {
    public static function execute(DTOInterface $dto): Builder
    {
        if (! ($dto instanceof UserQueryDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', UserQueryDTO::class, get_class($dto)));
        }

        $users = Models\User::query();
        $users = self::filter_by_search_term($users, $dto->search);


        return $users;
    }

    private static function filter_by_search_term(Builder $builder, string $search): Builder
    {
        $keywords = explode(' ', $search);
        $keywords = array_diff($keywords, ['']);

        if (!empty($keywords)) {
            $builder = $builder->where(function ($query) use ($keywords) {
                $query->where('name', 'LIKE', "%{$keywords[0]}%")
                    ->orWhere('username', 'LIKE', "%{$keywords[0]}%");
                for ($i = 1; $i < count($keywords); $i++) {
                    $query->orWhere('name', 'LIKE', "%{$keywords[$i]}%")
                        ->orWhere('username', 'LIKE', "%{$keywords[$i]}%");
                }
            });
        }

        return $builder;
    }
}