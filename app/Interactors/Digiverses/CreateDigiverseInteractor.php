<?php

namespace App\Interactors\Digiverses;

use App\Interactors\InteractorInterface;
use App\DTOs\Digiverses\Requests\CreateDigiverseDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class CreateDigiverseInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof CreateDigiverseDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', CreateDigiverseDTO::class, get_class($dto)));
        }

        $user = Auth::user();

        $is_challenge = 0;
        if (isset($dto->is_challenge) && (int) $dto->is_challenge === 1) {
            $is_challenge = 1;
        }

        $digiverse = Models\Collection::create([
            'title' => $dto->title,
            'description' => $dto->description,
            'user_id' => $user->id,
            'type' => 'digiverse',
            'is_available' => 1,
            'approved_by_admin' => 1,
            'show_only_in_collections' => 0,
            'views' => 0,
            'is_challenge' => $dto->is_challenge,
        ]);

        if (!is_null($dto->max_subscribers)) {
            $digiverse->max_subscribers = $dto->max_subscribers;
            $digiverse->save();
        }        

        self::addPrices($digiverse, $dto->price_amount, $dto->price_interval, $dto->price_interval_amount);
        self::addTags($digiverse, $dto->tags);
        self::addCover($digiverse, $dto->cover_asset_id);
        self::addTrailer($digiverse, $dto->trailer_id);
        self::addBenefactors($digiverse, $user->id);
        return $digiverse;
    }

    private static function addCover($digiverse, $cover_asset_id)
    {
        $digiverse->cover()->attach($cover_asset_id, [
            'id' => Str::uuid(),
            'purpose' => 'cover',
        ]);
    }

    private static function addPrices($digiverse, $price_amount, $price_interval, $price_interval_amount)
    {
        $digiverse->prices()->create([
            'amount' => $price_amount,
            'interval' => $price_interval,
            'interval_amount' => $price_interval_amount,
        ]);
    }

    private static function addBenefactors($digiverse, $user_id)
    {
        $digiverse->benefactors()->create([
            'user_id' => $user_id,
            'share' => 100,
        ]);
    }

    private static function addTags($digiverse, $tags) 
    {
        if (isset($tags) && is_array($tags)) {
            foreach ($tags as $tag_id) {
                $digiverse->tags()->attach($tag_id, [
                    'id' => Str::uuid(),
                ]);
            }
        }
    }

    private static function addTrailer($digiverse, $trailer_id)
    {
        if (isset($trailer_id)) {
            $digiverse->cover()->attach($trailer_id, [
                'id' => Str::uuid(),
                'purpose' => 'trailer',
            ]);
        }
    }
}
