<?php

namespace App\Interactors\Collections;

use App\Interactors\InteractorInterface;
use App\DTOs\Collections\Requests\CreateCollectionDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class CreateCollectionInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof CreateCollectionDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', CreateCollectionDTO::class, get_class($dto)));
        }
        $user = Auth::user();
        $collection = Models\Collection::create([
            'title' => $dto->title,
            'description' => $dto->description,
            'user_id' => $user->id,
            'type' => 'collection',
            'is_available' => 1,
            'approved_by_admin' => 1,
            'show_only_in_collections' => 0,
            'views' => 0,
            'is_challenge' => 0,
        ]);

        $dto->digiverse->childCollections()->attach($collection->id, [
            'id' => Str::uuid(),
        ]);

        self::addPrices($collection, $dto->price_amount);
        self::addTags($collection, $dto->tags);
        self::addCover($collection, $dto->cover_asset_id);
        self::addBenefactors($collection, $user->id); 
        return $collection;
    }

    private static function addBenefactors($collection, $user_id)
    {
        $collection->benefactors()->create([
            'user_id' => $user_id,
            'share' => 100,
        ]);  
    }

    private static function addCover($collection, $cover_asset_id)
    {
        $collection->cover()->attach($cover_asset_id, [
            'id' => Str::uuid(),
            'purpose' => 'cover',
        ]);
    }

    private static function addTags($collection, $tags) 
    {
        if (isset($tags) && is_array($tags)) {
            foreach ($tags as $tag_id) {
                $collection->tags()->attach($tag_id, [
                    'id' => Str::uuid(),
                ]);
            }
        }
    }

    private static function addPrices($collection, $price_amount) 
    {
        $collection->prices()->create([
            'amount' => $price_amount,
            'interval' => 'one-off',
            'interval_amount' => 1,
        ]);
    }
}
