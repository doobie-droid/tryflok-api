<?php

namespace App\Interactors\Collections;

use App\Interactors\InteractorInterface;
use App\DTOs\Digiverses\Requests\CreateCollectionDTO;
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

        $collection->benefactors()->create([
            'user_id' => $user->id,
            'share' => 100,
        ]);

        $collection->prices()->create([
            'amount' => $dto->price_amount,
            'interval' => 'one-off',
            'interval_amount' => 1,
        ]);

        if (isset($dto->tags) && is_array($dto->tags)) {
            foreach ($dto->tags as $tag_id) {
                $collection->tags()->attach($tag_id, [
                    'id' => Str::uuid(),
                ]);
            }
        }

        $collection->cover()->attach($dto->cover_asset_id, [
            'id' => Str::uuid(),
            'purpose' => 'cover',
        ]);

        return $collection;
    }
}
