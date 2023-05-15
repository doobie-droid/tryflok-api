<?php

namespace App\Interactors\Contents;

use App\Interactors\InteractorInterface;
use App\DTOs\Contents\Requests\YoutubeMigrateDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;
use App\Jobs\Content\MigrateYoutubeVideo as MigrateYoutubeVideoJob;

class YoutubeMigrateInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof YoutubeMigrateDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', YoutubeMigrateDTO::class, get_class($dto)));
        }

        foreach ($dto->urls as $url) {
            MigrateYoutubeVideoJob::dispatch([
                'url' => $url['url'],
                'price_in_dollars' => $url['price_in_dollars'],
                'digiverse' => $dto->digiverse,
                'user' => Auth::user(),
            ]);
        }
        return null;
    }
}
