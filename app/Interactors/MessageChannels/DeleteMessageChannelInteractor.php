<?php

namespace App\Interactors\MessageChannels;

use App\Interactors\InteractorInterface;
use App\DTOs\MessageChannels\Requests\DeleteMessageChannelDTO;
use App\DTOs\DTOInterface;
use App\Models;
use InvalidArgumentException;
use App\Jobs\MessageChannels\MessageChannelDeletion as MessageChannelDeletionJob;

class DeleteMessageChannelInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof DeleteMessageChannelDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', DeleteMessageChannelDTO::class, get_class($dto)));
        }
        if (!$dto->delete_reason) {
            $dto->delete_reason = 'None Provided';
        }

        MessageChannelDeletionJob::dispatch([
            'message_channel' => $dto->messageChannel
        ]);

        $dto->messageChannel->delete_reason = $dto->delete_reason;
        $dto->messageChannel->save();
        $dto->messageChannel->delete();

        return $dto->messageChannel;
    }
}
