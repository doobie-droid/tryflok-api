<?php

namespace App\DTOs\MessageChannels\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Toggle subscription To Message Channel",
 *      description="toggles subscription to message channel request",
 *      type="object",
 *      schema="ToggleSubscriptionToMessageChannel"
 * )
 */
class ToggleSubscriptionToMessageChannelDTO extends DTOAbstract implements DTOInterface
{   
    public $auto_renew;
    public $email; 

    protected function configureValidatorRules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'auto_renew' => ['sometimes', 'required', 'numeric', 'integer', 'min:0', 'max:1'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->email = $data['email'] ?? null;
        $this->auto_renew = $data['auto_renew'] ?? null;
        return true;
    }
}
