<?php

namespace App\Interactors\Digiverses;

use App\Interactors\InteractorInterface;
use App\DTOs\Digiverses\Requests\ShowDigiverseDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class ShowDigiverseInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof ShowDigiverseDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', ShowDigiverseDTO::class, get_class($dto)));
        }

        if (Auth::user() == null || Auth::user()->id == null) {
            $user_id = '';
        } else {
            $user_id = Auth::user()->id;
        }

        $digiverse = Models\Collection::where('id', $dto->id)
            ->eagerLoadBaseRelations($user_id)
            ->first();
        $digiverse->content_types_available = $digiverse->contentTypesAvailable($user_id);

        return $digiverse;
    }
}
