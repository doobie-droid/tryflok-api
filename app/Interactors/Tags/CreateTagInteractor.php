<?php

namespace App\Interactors\Tags;

use App\Interactors\InteractorInterface;
use App\DTOs\Tags\Requests\CreateTagDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class CreateTagInteractor implements InteractorInterface {
    public static function execute(DTOInterface $dto): mixed
    {
        if (! ($dto instanceof CreateTagDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', CreateTagDTO::class, get_class($dto)));
        }

        foreach ($dto->tags as $tag) {
            $dbTag = Models\Tag::where('name', $tag)->first();
            if ( is_null($dbTag)) {
                $tag = Models\Tag::create([
                    'name' => strToLower($tag['name']),
                    'tag_priority' => 1,
                ]);
                Auth::user()->tags()->attach($tag->id, [
                    'id' => Str::uuid(),
                ]);
        }
        }

        return $dto->tags;
    }
}