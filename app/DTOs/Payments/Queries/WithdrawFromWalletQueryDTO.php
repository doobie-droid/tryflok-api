<?php

namespace App\DTOs\Payments\Queries;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class WithdrawFromWalletQueryDTO extends DTOAbstract implements DTOInterface
{   
    public $user;
    public $total_amount_in_flk;

    protected function configureValidatorRules(): array
    {
        return [];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->user = $data['user'] ?? null;
        $this->total_amount_in_flk = $data['total_amount_in_flk'] ?? null;
        return true;
    }
}
