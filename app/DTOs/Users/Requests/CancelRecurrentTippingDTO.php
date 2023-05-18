<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class CancelRecurrentTippingDTO extends DTOAbstract implements DTOInterface
{   
    public $id;
    public $email;

    protected function configureValidatorRules(): array
    {
        return [
            'id' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
            'email' => ['sometimes', 'string', 'email', 'max:255', 'exists:user_tips,tipper_email'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->id = $data['id'] ?? null;
        $this->email = $data['email'] ?? null;
        return true;
    }
}
