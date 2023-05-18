<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class RemovePaymentAccountDTO extends DTOAbstract implements DTOInterface
{   
    public $accounts;

    protected function configureValidatorRules(): array
    {
        return [
            'accounts' => ['required'],
            'accounts.*' => ['required', 'string', 'exists:payment_accounts,id'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->accounts = $data['accounts'] ?? null;
        return true;
    }
}
