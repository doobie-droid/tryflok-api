<?php

namespace App\Interactors\Collections;

use App\Interactors\InteractorInterface;
use App\DTOs\Digiverses\Requests\UpdateCollectionDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class UpdateCollectionInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof UpdateCollectionDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', UpdateCollectionDTO::class, get_class($dto)));
        }

        $data = remove_null([
            'title' => $dto->title,
            'description' => $dto->description,
            'is_available' => $dto->is_available,
            'max_subscribers' => $dto->max_subscribers,
        ]);
       
        $collection = $dto->collection;
        $collection->fill($data);
        $collection->save();

        self::updateTags($collection, $dto->tags);
        self::updateCover($collection, $dto->cover);
        self::updatePrice($collection, $dto->price);
        return $collection;
    }

    private static function updateTags($collection, $tags)
    {
        if (isset($tags) && is_array($tags)) {
            foreach ($tags as $tag) {
                switch ($tag['action']) {
                    case 'add':
                        $collection->tags()->syncWithoutDetaching([
                            $tag['id'] => [
                                'id' => Str::uuid(),
                            ],
                        ]);
                        break;
                    case 'remove':
                        $collection->tags()->detach($tag['id']);
                        break;
                }
            }
        }
    }

    private static function updateCover($collection, $cover)
    {
        if (! is_null($cover) && array_key_exists('asset_id', $cover) && ! is_null($cover['asset_id']) && $cover['asset_id'] != '') {
            $oldCover = $collection->cover()->first();
            if (! is_null($oldCover)) {
                $collection->cover()->detach($oldCover->id);
                $oldCover->delete();
            }
            
            $collection->cover()->attach($cover['asset_id'], [
                'id' => Str::uuid(),
                'purpose' => 'cover',
            ]);
        }  
    }

    private static function updatePrice($collection, $price)
    {
        if (isset($price) && array_key_exists('id', $price)) {
            $price = $collection->prices()->first();

            if (array_key_exists('amount', $price) && ! is_null($price['amount'])) {
                $price->amount = $price['amount'];
            }
            $price->save();
        }
    }
}
