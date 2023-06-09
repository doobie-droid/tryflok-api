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
 *      required={"name", "email", "provider", "sign_in_type"},
 *      schema="RegisterRequest"
 * )
 */
class SocialSignInDTO extends DTOAbstract implements DTOInterface
{
    /**
     * name of user
     * @var string
     * @OA\Property()
     */
    public $name;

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

     /**
     * Id token of user
     * @var string
     * @OA\Property()
     */
    public $id_token;

     /**
     * sign in source either android, ios or web
     * @var string
     * @OA\Property()
     */
    public $sign_in_source;

     /**
     * type either register or login
     * @var string
     * @OA\Property()
     */
    public $sign_in_type;

    /**
     * provider either google, apple or google-web
     * @var string
     * @OA\Property()
     */
    public $provider;


    protected function configureValidatorRules(): array
    {
        return [
            'name' => ['required_if:provider,google', 'string', 'max:255'],
            'email' => ['required_if:provider,google', 'string', 'email', 'max:255', new EmailCheck()],
            'provider' => ['required', 'string', 'in:google,apple,google-web'],
            'referral_id' => ['sometimes', 'nullable','string'],
            'id_token' => ['required_if:provider,google,apple', 'string'],
            'sign_in_type' => ['required', 'string', 'in:register,login'],
            'sign_in_source' => ['required_if:provider,google', 'string', 'in:ios,android,web'],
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
        $this->email = $data['email'] ?? null;
        $this->referral_id = $data['referral_id'] ?? null;
        $this->firebase_token = $data['firebase_token'] ?? null;
        $this->phone_number = $data['phone_number'] ?? null;
        $this->provider = $data['provider'] ?? null;
        $this->id_token = $data['id_token'] ?? null;
        $this->sign_in_type = $data['sign_in_type'] ?? null;
        $this->sign_in_source = $data['sign_in_source'] ?? null;
        return true;
    }
}
