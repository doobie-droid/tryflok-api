<?php

namespace App\DTOs\Auth\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Rules\ExistsInAny;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Login Request",
 *      description="Login user request body data",
 *      type="object",
 *      required={"username","password"},
 *      schema="LoginRequest"
 * )
 */
class LoginDTO extends DTOAbstract implements DTOInterface
{
    /**
     * username or email of user
     * @var string
     * @OA\Property()
     */
    public $username;

    /**
     * password of user
     * @var string
     * @OA\Property()
     */
    public $password;

    /**
     * notification token provider for push notifications. Only firebase for now. It is required if notification_token is passed
     * @var string
     * @OA\Property()
     */
    public $notification_token_provider;

    /**
     * notification token for push notifications. It is required if notification_token_provider is passed
     * @var string
     * @OA\Property()
     */
    public $notification_token;

    protected function configureValidatorRules(): array
    {
        $token_providers = join(",", Enums\NotificationTokenProvider::getValues());
        return [
            'username' => ['required', 'string', new ExistsInAny('users', ['username', 'email'])],
            'password' => ['required', 'string'],
            'notification_token_provider' => ['sometimes', 'required_with:notification_token', 'string', "in:{$token_providers}"],
            'notification_token' => ['sometimes', 'required_with:notification_token_provider', 'string'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->username = $data['username'] ?? null;
        $this->password = $data['password'] ?? null;
        $this->notification_token_provider = $data['notification_token_provider'] ?? null;
        $this->notification_token = $data['notification_token'] ?? null;

        return true;
    }
}
