<?php

namespace App\Interactors\Digiverses;

use App\Interactors\InteractorInterface;
use App\DTOs\Digiverses\Requests\UpdateDigiverseDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class UpdateDigiverseInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof UpdateDigiverseDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', UpdateDigiverseDTO::class, get_class($dto)));
        }
        
        $dto->digiverse->title = $dto->title;
        $dto->digiverse->description = $dto->description;
        $dto->digiverse->is_available = $dto->is_available;
        $dto->digiverse->max_subscribers = $dto->max_subscribers;
        // $dto->digiverse->fill($dto->only('title', 'description', 'is_available', 'max_subscribers'));
        $dto->digiverse->save();

        if (isset($dto->price) && array_key_exists('id', $dto->price)) {
            $price = $digiverse->prices()->where('id', $dto->price['id'])->first();

            if (array_key_exists('amount', $dto->price) && !is_null($dto->price['amount'])) {
                $price->amount = $dto->price['amount'];
            }

            if (array_key_exists('interval', $dto->price) && !is_null($dto->price['interval'])) {
                $price->interval = $dto->price['interval'];
            }

            if (array_key_exists('interval_amount', $dto->price) && !is_null($dto->price['interval_amount'])) {
                $price->interval_amount = $dto->price['interval_amount'];
            }

            $price->save();
        }

        if (!is_null($dto->cover) && array_key_exists('asset_id', $dto->cover) && !is_null($dto->cover['asset_id']) && $dto->cover['asset_id'] != '') {
            $oldCover = $digiverse->cover()->first();
            if (!is_null($oldCover)) {
                $digiverse->cover()->detach($oldCover->id);
                $oldCover->delete();
            }

            $digiverse->cover()->attach($dto->cover['asset_id'], [
                'id' => Str::uuid(),
                'purpose' => 'cover',
            ]);
        }

        if (!is_null($dto->trailer) && array_key_exists('asset_id', $dto->trailer) && !is_null($dto->trailer['asset_id']) && $dto->trailer['asset_id'] != '') {
            $oldTrailer = $digiverse->trailerVideo()->first();
            if (!is_null($oldTrailer)) {
                $digiverse->trailerVideo()->detach($oldTrailer->id);
                $oldTrailer->delete();
            }

            $digiverse->trailerVideo()->attach($dto->trailer['asset_id'], [
                'id' => Str::uuid(),
                'purpose' => 'trailer',
            ]);
        }

        if (isset($dto->tags) && is_array($dto->tags)) {
            foreach ($dto->tags as $tag) {
                switch ($tag['action']) {
                    case 'add':
                        $digiverse->tags()->syncWithoutDetaching([
                            $tag['id'] => [
                                'id' => Str::uuid(),
                            ],
                        ]);
                        break;
                    case 'remove':
                        $digiverse->tags()->detach($tag['id']);
                        break;
                }
            }
        }
        return $digiverse;
    }
}
