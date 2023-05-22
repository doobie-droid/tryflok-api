<?php

namespace App\DTOs\Auth\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Login Via Otp Request",
 *      description="Login user via otp request body data",
 *      type="object",
 *      required={"code"},
 *      schema="LoginViaOtpRequest"
 * )
 */
class LoginViaOtpDTO extends DTOAbstract implements DTOInterface
{
    /**
     * code
     * @var string
     * @OA\Property()
     */
    public $code;

    protected function configureValidatorRules(): array
    {
        return [
            'code' => ['required', 'string', 'exists:otps,code'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->code = $data['code'] ?? null;
        return true;
    }
}
