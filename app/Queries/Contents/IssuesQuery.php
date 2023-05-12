<?php

namespace App\Queries\Contents;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\Digiverses\Queries\GetIssuesDTO;
use App\Models;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class ContentQuery implements QueryInterface {
    public static function execute(DTOInterface $dto): Builder
    {
        if (! ($dto instanceof GetIssuesDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', GetIssuesDTO::class, get_class($dto)));
        }

        $issues = $dto->content->issues();
            if ($dto->user_id !== $dto->content->user_id) {
                $issues = $issues->where('is_available', 1);
            }

            $keywords = explode(' ', $dto->keyword);
            $keywords = array_diff($keywords, ['']);
            if (!empty($keywords)) {
                $issues = $issues->where(function ($query) use ($keywords) {
                    $query->where('title', 'LIKE', "%{$keywords[0]}%")
                        ->orWhere('description', 'LIKE', "%{$keywords[0]}%");
                    for ($i = 1; $i < count($keywords); $i++) {
                        $query->orWhere('title', 'LIKE', "%{$keywords[$i]}%")
                            ->orWhere('description', 'LIKE', "%{$keywords[$i]}%");
                    }
                });
            }

        return $issues;
    }
}