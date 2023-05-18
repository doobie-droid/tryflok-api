<?php

namespace App\Interactors\Users;

use App\Interactors\InteractorInterface;
use App\DTOs\Users\Requests\UpdateBasicDataDTO;
use App\DTOs\DTOInterface;
use InvalidArgumentException;
use Illuminate\Support\Str;

class UpdateBasicDataInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof UpdateBasicDataDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', UpdateBasicDataDTO::class, get_class($dto)));
        }

        $data = remove_null([
            'name' => $dto->name,
            'email' => $dto->email,
            'dob' => $dto->dob,
            'bio' => $dto->bio,
        ]);
       
        $user = $dto->user;
        $user->fill($data);
        $user->save();

        if (! is_null($dto->username)) {
            $user->username = $dto->username;
            $user->save();
        }

        if (! is_null($dto->profile_picture)) {
            $oldPicture = $user->profile_picture()->first();
            if (! is_null($oldPicture)) {
                $user->profile_picture()->detach($oldPicture->id);
                $oldPicture->delete();
            }
            $user->profile_picture()->attach($dto->profile_picture, [
                'id' => Str::uuid(),
                'purpose' => 'profile-picture',
            ]);
        }
       
        return $user;
    }
}
