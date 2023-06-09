<?php

namespace App\DTOs\Auth\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;
use App\Rules\EmailCheck;

/**
 * @OA\Schema(
 *      title="Reset Password Request",
 *      description="Resets a user's password",
 *      type="object",
 *      required={"name", "username", "email", "password"},
 *      schema="RegisterRequest"
 * )
 */
class RegisterDTO extends DTOAbstract implements DTOInterface
{
    /**
     * name of user
     * @var string
     * @OA\Property()
     */
    public $name;

     /**
     * username of user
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
     * email of user
     * @var string
     * @OA\Property()
     */
    public $email;

    /**
     * referral id of user
     * @var string
     * @OA\Property()
     */
    public $referral_id;

     /**
     * firebase token of user
     * @var string
     * @OA\Property()
     */
    public $firebase_token;

     /**
     * phone number of user
     * @var string
     * @OA\Property()
     */
    public $phone_number;


    protected function configureValidatorRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'max:20', 'unique:users,username', 'regex:/^[A-Za-z0-9_]*$/'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email', new EmailCheck()],
            'password' => ['required', 'string', 'confirmed'],
            'referral_id' => ['sometimes', 'nullable','string'],
            'firebase_token' => ['sometimes', 'nullable','string'],
            'phone_number' => ['sometimes', 'nullable', 'string'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->name = $data['name'] ?? null;
        $this->username = $data['username'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->password = $data['password'] ?? null;
        $this->referral_id = $data['referral_id'] ?? null;
        $this->firebase_token = $data['firebase_token'] ?? null;
        $this->phone_number = $data['phone_number'] ?? null;
        return true;
    }
}
