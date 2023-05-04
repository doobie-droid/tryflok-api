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

        $digiverse->benefactors()->create([
            'user_id' => $user->id,
            'share' => 100,
        ]);

        $digiverse->prices()->create([
            'amount' => $dto->price_amount,
            'interval' => $dto->price_interval,
            'interval_amount' => $dto->price_interval_amount,
        ]);

        if (isset($dto->tags) && is_array($dto->tags)) {
            foreach ($dto->tags as $tag_id) {
                $digiverse->tags()->attach($tag_id, [
                    'id' => Str::uuid(),
                ]);
            }
        }

        $digiverse->cover()->attach($dto->cover_asset_id, [
            'id' => Str::uuid(),
            'purpose' => 'cover',
        ]);

        if (isset($dto->trailer_id)) {
            $digiverse->cover()->attach($dto->trailer_id, [
                'id' => Str::uuid(),
                'purpose' => 'trailer',
            ]);
        }

        $digiverse = Models\Collection::where('id', $digiverse->id)
            ->eagerLoadBaseRelations()
            ->first();
        return $digiverse;
    }
}
