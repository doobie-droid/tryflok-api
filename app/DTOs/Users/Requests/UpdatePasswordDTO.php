<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Update password",
 *      description="Update password",
 *      type="object",
 *      schema="UpdatePassword"
 * )
 */
class UpdatePasswordDTO extends DTOAbstract implements DTOInterface
{   
    /**
     *old password
     * @var string
     * @OA\Property()
     */
    public $old;

    /**
     *new password
     * @var string
     * @OA\Property()
     */
    public $password;

    protected function configureValidatorRules(): array
    {
        return [
            'old' => ['required', 'string'],
            'password' => ['required', 'string', 'min:4', 'confirmed'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->old = $data['old'] ?? null;
        $this->password = $data['password'] ?? null;
        return true;
    }
}
