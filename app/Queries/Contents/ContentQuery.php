<?php

namespace App\Queries\Contents;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\Digiverses\Queries\DigiverseQueryDTO;
use App\Models;
use App\Enums;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class ContentQuery implements QueryInterface {
    public static function execute(DTOInterface $dto): Builder
    {
        if (! ($dto instanceof DigiverseQueryDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', DigiverseQueryDTO::class, get_class($dto)));
        }
        $contents = Models\Content::query();
        
        $contents = self::filter_by_search_keywords($contents, $dto->keyword);
        $contents = self::filter_by_tags($contents, $dto->tags);
        $contents = self::filter_by_creators($contents, $dto->creators);
        $contents = self::types($contents, $dto->types);
        $contents = self::active_live_content($contents, $dto->active_live_content);
        $contents = self::filter_by_challenge_only($contents, $dto->challenge_only);
        $contents = self::filter_by_date($contents);
        $contents = self::filter_by_availability($contents, $dto->collection->user_id, $dto->user_id);

        return $contents;
    }

    private static function filter_by_date(Builder $builder) 
    {
        $builder = $builder
        ->whereNull('archived_at')
        ->where(function ($query) {
            $query->whereNull('live_ended_at')->orWhere('live_ended_at', '>=', now()->subHours(2));
        });

        return $builder;
    }

    private static function filter_by_availability(Builder $builder, $collection_user_id, $user_id)
    {
        if ($user_id !== $collection_user_id) {
            $builder = $builder->where('is_available', 1)->where('approved_by_admin', 1);
        }
        return $builder;
    }

    private static function filter_by_search_keywords(Builder $builder, string $keyword): Builder
    {
        $keywords = explode(' ', $keyword);
        $keywords = array_diff($keywords, ['']);
        if (!empty($keywords)) {
            $builder = $builder->where(function ($query) use ($keywords) {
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
            $builder = $builder->whereHas('tags', function (Builder $query) use ($tags) {
                $query->whereIn('tags.id', $tags);
            });
        }
        return $builder;
    }

    private static function filter_by_creators(Builder $builder, array $creators): Builder
    {
        if (!empty($creators)) {
            $builder = $builder->whereIn('user_id', $creators);
        }
        return $builder;
    }

    private static function types(Builder $builder, array $types): Builder
    {
        if (!empty($types)) {
            $builder = $builder->whereIn('type', $types);
        }
        return $builder;
    }

    private static function active_live_content(Builder $builder, bool $active_live_content): Builder
    {
        if ($active_live_content === 'true') {
            $builder = $builder->where(function ($query) {
                $query->where('live_status', 'active')
                    ->orWhere('live_status', 'inactive');
            });
        }
        return $builder;
    }

    private static function filter_by_challenge_only(Builder $builder, bool $challenge_only): Builder
    {
        if ($challenge_only === 'true') {
            $builder = $builder->where('is_challenge', 1);
        }
        return $builder;
    }
}