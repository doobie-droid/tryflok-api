<?php

namespace App\Interactors\Users;

use App\Interactors\InteractorInterface;
use App\DTOs\Users\Requests\JoinExternalCommunityDTO;
use App\DTOs\DTOInterface;
use App\Models;
use InvalidArgumentException;
use Illuminate\Support\Facades\Auth;

class JoinExternalCommunityInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof JoinExternalCommunityDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', JoinExternalCommunityDTO::class, get_class($dto)));
        }

        $externalCommunity = Models\ExternalCommunity::where('user_id', $dto->id)->where('email', $dto->email)->first();
        if (is_null($externalCommunity))
        {
            $externalCommunity = Models\ExternalCommunity::create([
                'user_id' => $dto->id,
                'email' => $dto->email,
                'name' => $dto->name,
            ]);
        }
        return $externalCommunity;
    }
}
