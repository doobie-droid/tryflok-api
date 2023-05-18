<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;
use App\Rules\AssetType as AssetTypeRule;

/**
 * @OA\Schema(
 *      title="Update password",
 *      description="Update password",
 *      type="object",
 *      schema="UpdatePassword"
 * )
 */
class UpdateBasicDataDTO extends DTOAbstract implements DTOInterface
{   
    /**
     *name of user
     * @var string
     * @OA\Property()
     */
    public $name;

    /**
     *username
     * @var string
     * @OA\Property()
     */
    public $username;

    /**
     *date of birth
     * @var string
     * @OA\Property()
     */
    public $dob;

    /**
     *profile picture
     * @var string
     * @OA\Property()
     */
    public $profile_picture;

    /**
     *bio
     * @var string
     * @OA\Property()
     */
    public $bio;
    public $user;
    public $email;

    protected function configureValidatorRules(): array
    {
        return [
            'name' => ['sometimes', 'nullable', 'string' ],
            'username' => ['sometimes', 'nullable', 'regex:/^[A-Za-z0-9_]*$/'],
            'dob' => ['sometimes', 'nullable', 'date'],
            'profile_picture' => ['sometimes', 'nullable', 'string', 'exists:assets,id', new AssetTypeRule('image')],
            'bio' => ['sometimes', 'nullable', 'string'],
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
        $this->dob = $data['dob'] ?? null;
        $this->profile_picture = $data['profile_picture'] ?? null;
        $this->bio = $data['bio'] ?? null;
        $this->user = $data['user'] ?? null;
        $this->email = $data['email'] ?? null;
        return true;
    }
}
