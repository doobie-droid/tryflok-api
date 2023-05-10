<?php

namespace App\Queries\Digiverse;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\Digiverse\Queries\DigiverseQueryDTO;
use App\Models;
use App\Enums;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class DigiverseQuery implements QueryInterface {
    public static function execute(DTOInterface $dto): Builder
    {
        if (! ($dto instanceof DigiverseQueryDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', DigiverseQueryDTO::class, get_class($dto)));
        }

        $digiverses = Collection::where('type', 'digiverse')->where('user_id', $dto->user_id);

        $digiverses = self::filter_by_search_keywords($digiverses, $dto->keywords);
        $digiverses = self::filter_by_tags($digiverses, $dto->tags);

        return $digiverses;
    }

    private static function filter_by_keywords(Builder $builder, string $keywords): Builder
    {
        if (!empty($keywords)) {
            $digiverses = $builder->where(function ($query) use ($keywords) {
                $query->where('title', 'LIKE', "%{$keywords[0]}%")
                    ->orWhere('description', 'LIKE', "%{$keywords[0]}%");
                for ($i = 1; $i < count($keywords); $i++) {
                    $query->orWhere('title', 'LIKE', "%{$keywords[$i]}%")
                        ->orWhere('description', 'LIKE', "%{$keywords[$i]}%");
                }
            });
        }
        return $builder;
    }

    private static function filter_by_tags(Builder $builder, string $tags): Builder
    {
        if (!empty($tags)) {
            $digiverses = $builder->whereHas('tags', function (Builder $query) use ($tags) {
                $query->whereIn('tags.id', $tags);
            });
        }
        return $builder;
    }
}