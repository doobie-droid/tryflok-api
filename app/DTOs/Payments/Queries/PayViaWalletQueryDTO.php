<?php

namespace App\DTOs\Payments\Queries;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class PayViaWalletQueryDTO extends DTOAbstract implements DTOInterface
{   
    public $user;
    public $total_amount_in_flk;
    public $total_amount_in_dollars;
    public $items;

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
        $this->total_amount_in_dollars = $data['total_amount_in_dollars'] ?? null;
        $this->items = $data['items'] ?? null;
        return true;
    }
}
