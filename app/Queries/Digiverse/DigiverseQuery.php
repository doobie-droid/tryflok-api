<?php

namespace App\Queries\Digiverse;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\Digiverses\Queries\DigiverseQueryDTO;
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

        $digiverses = Models\Collection::where('type', 'digiverse')
                ->where('is_available', 1)
                ->where('approved_by_admin', 1)
                ->where('is_adult', 0)
                ->where('show_only_in_collections', 0)
                ->whereHas('contents', function (Builder $query) {
                    $query->where('is_available', 1)->where('approved_by_admin', 1)
                        ->whereNull('archived_at')
                        ->where(function ($query) {
                            $query->whereNull('live_ended_at')->orWhereDate('live_ended_at', '>=', now()->subHours(12));
                        });
                });
        $digiverses = self::filter_by_search_keywords($digiverses, $dto->keyword);
        $digiverses = self::filter_by_tags($digiverses, $dto->tags);
        $digiverses = self::filter_by_creators($digiverses, $dto->creators);

        return $digiverses;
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
}