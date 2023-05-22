<?php

namespace App\DTOs\Auth\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Reset Password Request",
 *      description="Resets a user's password",
 *      type="object",
 *      required={"token","password"},
 *      schema="ResetPasswordRequest"
 * )
 */
class ResetPasswordDTO extends DTOAbstract implements DTOInterface
{
    /**
     * token of user
     * @var string
     * @OA\Property()
     */
    public $token;

    /**
     * password of user
     * @var string
     * @OA\Property()
     */
    public $password;

    /**
     * firebase token of user
     * @var string
     * @OA\Property()
     */
    public $firebase_token;


    protected function configureValidatorRules(): array
    {
        return [
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'firebase_token' => ['sometimes', 'nullable','string'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->token = $data['token'] ?? null;
        $this->password = $data['password'] ?? null;
        $this->firebase_token = $data['firebase_token'] ?? null;
        return true;
    }
}
