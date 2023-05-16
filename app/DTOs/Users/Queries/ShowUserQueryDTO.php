<?php

namespace App\DTOs\Users\Queries;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class ShowUserQueryDTO extends DTOAbstract implements DTOInterface
{   
    public $user_id;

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
        $this->user_id = $data['user_id'] ?? null;
        return true;
    }
}
