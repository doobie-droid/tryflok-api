<?php

namespace App\Queries\MessageChannels;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\MessageChannels\Requests\ListSubscribersDTO;
use App\Models;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class SubscribersQuery implements QueryInterface {
    public static function execute(DTOInterface $dto): Builder
    {
        if (! ($dto instanceof ListSubscribersDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', ListSubscribersDTO::class, get_class($dto)));
        }

        if ($dto->expires_in != -1) {
            $active_subscribers = Models\MessageChannelMemberSubscription::where('status', 'active')
                ->where('message_channel_id', $dto->messageChannel->id)
                ->where('end', '<=', now()->addDays($dto->expires_in))
                ->pluck('channel_user_id');
        } else {
            $active_subscribers = Models\MessageChannelMemberSubscription::where('status', 'active')
                ->where('message_channel_id', $dto->messageChannel->id)
                ->pluck('channel_user_id');
        }

        $subscribers = Models\MessageChannelMember::where('is_active', 1)
            ->where('message_channel_id', $dto->messageChannel->id)
            ->whereIn('channel_user_id', $active_subscribers);

        $subscribers = self::filter_by_search_keywords($subscribers, $dto->keyword);

        return $subscribers;
    }

    private static function filter_by_search_keywords(Builder $builder, string $keyword): Builder
    {
        $keywords = explode(' ', $keyword);
        $keywords = array_diff($keywords, ['']);
        if (!empty($keywords)) {
            $builder = $builder->where(function ($query) use ($keywords) {
                $query->where('name', 'LIKE', "%{$keywords[0]}%")
                    ->orWhere('email', 'LIKE', "%{$keywords[0]}%");
                for ($i = 1; $i < count($keywords); $i++) {
                    $query->orWhere('name', 'LIKE', "%{$keywords[$i]}%")
                        ->orWhere('email', 'LIKE', "%{$keywords[$i]}%");
                }
            });
        }
        return $builder;
    }
}