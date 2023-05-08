<?php

namespace App\Interactors\Collections;

use App\Interactors\InteractorInterface;
use App\DTOs\Collections\Requests\AddOrRemoveContentDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class AddOrRemoveContentInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof AddOrRemoveContentDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', AddOrRemoveContentDTO::class, get_class($dto)));
        }
        $user = Auth::user();
        if (!is_null($dto->contents) && is_array($dto->contents)) {
            foreach ($dto->contents as $contentData) {
                if ($contentData['action'] === 'add') {
                    $dto->collection->contents()
                        ->syncWithoutDetaching([
                            $contentData['id'] => [
                                'id' => Str::uuid(),
                            ],
                        ]);
                }

                if ($contentData['action'] === 'remove') {
                    $dto->collection->contents()->detach($contentData['id']);
                }
            }
        }

        $dto->collection->content_types_available = $dto->collection->contentTypesAvailable($user->id);

        return $dto->collection;
    }
}
