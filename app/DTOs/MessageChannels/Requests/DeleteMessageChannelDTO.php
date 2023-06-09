<?php

namespace App\DTOs\MessageChannels\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Delete Message Channel",
 *      description="delete message channel request",
 *      type="object",
 *      schema="DeleteMessageChannel"
 * )
 */
class DeleteMessageChannelDTO extends DTOAbstract implements DTOInterface
{   
    public $delete_reason;
    public $messageChannel;

    protected function configureValidatorRules(): array
    {
        return [
            'delete_reason' => ['sometimes', 'string']
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->delete_reason = $data['delete_reason'] ?? null;
        $this->messageChannel = $data['messageChannel'] ?? null;
        return true;
    }
}
