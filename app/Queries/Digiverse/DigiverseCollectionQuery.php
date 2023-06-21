<?php

namespace App\Queries\Digiverse;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\Digiverses\Queries\DigiverseQueryDTO;
use App\Models;
use App\Enums;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class DigiverseCollectionQuery implements QueryInterface {
    public static function execute(DTOInterface $dto): Builder
    {
        if (! ($dto instanceof DigiverseQueryDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', DigiverseQueryDTO::class, get_class($dto)));
        }

        $collections = Models\Collection::query();

        $collections = self::filter_by_search_keywords($collections, $dto->keyword);
        $collections = self::filter_by_tags($collections, $dto->tags);
        $collections = self::filter_by_creators($collections, $dto->creators);
        $collections = self::filter_by_types($collections, $dto->types);
        $contents = self::filter_by_archived_at($collections);
        $contents = self::filter_by_availability($collections, $dto->digiverse->user_id, $dto->user_id);

        return $collections;
    }

    private static function filter_by_availability(Builder $builder, string $digiverse_user_id, string $user_id)
    {
        if ($user_id !== $digiverse->user_id) {
            $builder = $builder->where('is_available', 1)->where('approved_by_admin', 1);
        }  
        return $builder;
    }    

    private static function filter_by_archived_at(Builder $builder)
    {
        $builder = $builder->whereNull('archived_at');
        return $builder;
    }

    private static function filter_by_keywords(Builder $builder, string $keyword): Builder
    {
        $keywords = explode(' ', $keyword);
        $keywords = array_diff($keywords, ['']);
        if (!empty($keywords)) {
            $collections = $collections->where(function ($query) use ($keywords) {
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

    private static function filter_by_tags(Builder $builder, array $tags): Builder
    {
        if (!empty($tags)) {
            $collections = $builder->whereHas('tags', function (Builder $query) use ($tags) {
                $query->whereIn('tags.id', $tags);
            });
        }
        return $builder;
    }

    private static function filter_by_creators(Builder $builder, array $creators): Builder
    {
        if (!empty($creators)) {
            $collections = $builder->whereIn('user_id', $creators);
        }
        return $builder;
    }

    private static function filter_by_types(Builder $builder, array $types): Builder
    {
        if (!empty($types)) {
            $collections = $builder->whereIn('type', $types);
        }
        return $builder;
    }
}