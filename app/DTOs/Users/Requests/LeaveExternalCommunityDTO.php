<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class LeaveExternalCommunityDTO extends DTOAbstract implements DTOInterface
{   
    public $email;

    protected function configureValidatorRules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->email = $data['email'] ?? null;
        return true;
    }
}
