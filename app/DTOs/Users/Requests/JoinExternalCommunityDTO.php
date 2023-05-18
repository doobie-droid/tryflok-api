<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class JoinExternalCommunityDTO extends DTOAbstract implements DTOInterface
{   
    public $email;
    public $id;
    public $name;

    protected function configureValidatorRules(): array
    {
        return [
            'id' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'name' => ['sometimes', 'nullable', 'string'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->email = $data['email'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        return true;
    }
}
