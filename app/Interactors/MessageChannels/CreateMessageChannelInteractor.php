<?php

namespace App\Interactors\MessageChannels;

use App\Interactors\InteractorInterface;
use App\DTOs\MessageChannels\Requests\CreateMessageChannelDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class CreateMessageChannelInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof CreateMessageChannelDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', CreateMessageChannelDTO::class, get_class($dto)));
        }

        $user = Auth::user();

        $messageChannel = Models\MessageChannel::create([
            'group_channel_id' => $dto->group_id,
            'group_name' => $dto->group_name,
            'user_id' => $user->id,
            'provider' => $dto->provider,
            'type' => $dto->type,
        ]);

        if (!is_null($dto->description)) {
            $messageChannel->description = $dto->description;
            $messageChannel->save();
        }

        $messageChannel->prices()->create([
            'amount' => $dto->price['amount'],
            'interval' => 'monthly',
            'interval_amount' => 1,
        ]);

        $messageChannel->benefactors()->create([
            'user_id' => $user->id,
            'share' => 100,
        ]);

        if (!is_null($dto->cover) && array_key_exists('asset_id', $dto->cover) && !is_null($dto->cover['asset_id']) && $dto->cover['asset_id'] != '') {
            $messageChannel->cover()->attach($dto->cover['asset_id'], [
                'id' => Str::uuid(),
                'purpose' => 'cover',
            ]);
        }        

        return $messageChannel;
    }
}
