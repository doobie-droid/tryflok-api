<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="RespondToChallenge",
 *      description="Respond to challenge",
 *      type="object",
 *      schema="RespondToChallengeRequest"
 * )
 */
class RespondToChallengeDTO extends DTOAbstract implements DTOInterface
{
    /**
     * action to be taken,
     * @var string
     * @OA\Property
     */
    public $action;

    protected function configureValidatorRules(): array
    {
        return [
            'action' => ['required', 'string', 'in:accept,decline'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->action = $data['action'] ?? null;
        return true;
    }
}
