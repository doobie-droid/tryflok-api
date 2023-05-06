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
        
        $data = remove_null([
            'title' => $dto->title,
            'description' => $dto->description,
            'is_available' => $dto->is_available,
            'max_subscribers' => $dto->max_subscribers
        ]);
       
        $digiverse = $dto->digiverse;
        $digiverse->fill($data);
        $digiverse->save();

        self::updateTags($digiverse, $dto->tags);
        self::updateCover($digiverse, $dto->cover);
        self::updatePrice($digiverse, $dto->price);
        self::updateTrailer($digiverse, $dto->trailer);

        return $digiverse;
    }

    private static function updateTags($digiverse, $tags)
    {
        if (isset($tags) && is_array($tags)) {
            foreach ($tags as $tag) {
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
    }

    private static function updateTrailer($digiverse, $trailer) 
    {
        if (!is_null($trailer) && array_key_exists('asset_id', $trailer) && !is_null($trailer['asset_id']) && $trailer['asset_id'] != '') {
            $oldTrailer = $digiverse->trailerVideo()->first();
            if (!is_null($oldTrailer)) {
                $digiverse->trailerVideo()->detach($oldTrailer->id);
                $oldTrailer->delete();
            }

            $digiverse->trailerVideo()->attach($trailer['asset_id'], [
                'id' => Str::uuid(),
                'purpose' => 'trailer',
            ]);
        }
    }

    private static function updateCover($digiverse, $cover) 
    {
        if (!is_null($cover) && array_key_exists('asset_id', $cover) && !is_null($cover['asset_id']) && $cover['asset_id'] != '') {
            $oldCover = $digiverse->cover()->first();
            if (!is_null($oldCover)) {
                $digiverse->cover()->detach($oldCover->id);
                $oldCover->delete();
            }

            $digiverse->cover()->attach($cover['asset_id'], [
                'id' => Str::uuid(),
                'purpose' => 'cover',
            ]);
        }
        
    }

    private static function updatePrice($digiverse, $price)
    {
        if (isset($price) && array_key_exists('id', $price)) {
            $price = $digiverse->prices()->where('id', $price['id'])->first();

            if (array_key_exists('amount', $price) && !is_null($price['amount'])) {
                $price->amount = $price['amount'];
            }

            if (array_key_exists('interval', $price) && !is_null($price['interval'])) {
                $price->interval = $price['interval'];
            }

            if (array_key_exists('interval_amount', $price) && !is_null($price['interval_amount'])) {
                $price->interval_amount = $price['interval_amount'];
            }

            $price->save();
        }
    }
}
