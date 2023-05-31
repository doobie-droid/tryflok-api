<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Refer a user",
 *      description="Refer a user",
 *      type="object",
 *      schema="ReferUserRequest"
 * )
 */
class ReferUsersDTO extends DTOAbstract implements DTOInterface
{   
    /**
     * emails to be referred,
     * @var array
     * @OA\Property(
     *      @OA\Items(
     *          type="string",
     *      )
     * )
     */
    public $emails;

    protected function configureValidatorRules(): array
    {
        return [
            'emails' => ['required'],
            'emails.*.email' => ['required', 'email'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->emails = $data['emails'] ?? null;
        return true;
    }
}
