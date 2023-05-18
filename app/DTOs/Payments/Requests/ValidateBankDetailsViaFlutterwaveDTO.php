<?php

namespace App\DTOs\Payments\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Validate bank details via flutterwave",
 *      description="Validate bank details via flutterwave",
 *      type="object",
 *      schema="ValidateBankDetailsViaFlutterwaveRequest"
 * )
 */
class ValidateBankDetailsViaFlutterwaveDTO extends DTOAbstract implements DTOInterface
{   
    /**
     *amount to be withdrawn in flk cowries
     * @var string
     * @OA\Property()
     */
    public $account_number;
    public $bank_code;

    protected function configureValidatorRules(): array
    {
        return [
            'account_number' => ['required', 'string'],
            'bank_code' => ['required'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->bank_code = $data['bank_code'] ?? null;
        $this->account_number = $data['account_number'] ?? null;
        return true;
    }
}
