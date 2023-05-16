<?php

namespace App\DTOs\Payments\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Withdraw From wallet",
 *      description="Withdraw from wallet request",
 *      type="object",
 *      schema="WithdrawFromWalletRequest"
 * )
 */
class WithdrawFromWalletDTO extends DTOAbstract implements DTOInterface
{   
    /**
     *amount to be withdrawn in flk cowries
     * @var string
     * @OA\Property()
     */
    public $amount_in_flk;
    public $user_id;

    protected function configureValidatorRules(): array
    {
        return [
            'amount_in_flk' => ['required', 'integer', 'min:100'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->amount_in_flk = $data['amount_in_flk'] ?? null;
        $this->user_id = $data['user_id'] ?? null;
        return true;
    }
}
