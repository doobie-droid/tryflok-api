<?php

namespace App\Interactors\MessageChannels;

use App\Interactors\InteractorInterface;
use App\DTOs\MessageChannels\Requests\UpdateMessageChannelDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class UpdateMessageChannelInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof UpdateMessageChannelDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', UpdateMessageChannelDTO::class, get_class($dto)));
        }

        $user = Auth::user();

        if (!is_null($dto->cover) && array_key_exists('asset_id', $dto->cover) && !is_null($dto->cover['asset_id']) && $dto->cover['asset_id'] != '') {
            $oldCover = $dto->messageChannel->cover()->first();
            if (!is_null($oldCover)) {
                $dto->messageChannel->cover()->detach($oldCover->id);
                $oldCover->delete();
            }

            $dto->messageChannel->cover()->attach($dto->cover['asset_id'], [
                'id' => Str::uuid(),
                'purpose' => 'cover',
            ]);
        }

        if (!is_null($dto->group_name)) {
            $dto->messageChannel->group_name = $dto->group_name;
        }

        if (!is_null($dto->type)) {
            $dto->messageChannel->type = $dto->type;
        }

        if (!is_null($dto->currency)) {
            $dto->messageChannel->currency = $dto->currency;
        }

        if (!is_null($dto->description)) {
            $dto->messageChannel->description = $dto->description;
        }

        $dto->messageChannel->save();

        if (!is_null($dto->price)) {
            $price = $dto->messageChannel->prices()->first();
            if (is_null($price)) {
                $messageChannel->prices()->create([
                    'amount' => $dto->price['amount'],
                    'interval' => 'one-off',
                    'interval_amount' => 1,
                ]);
            } else {
                $price->amount = $dto->price['amount'];
                $price->save();
            }
        }
        return $dto->messageChannel;
    }
}
