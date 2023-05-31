<?php

namespace App\DTOs\Users\Queries;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class FollowUserQueryDTO extends DTOAbstract implements DTOInterface
{   
    public $user;
    public $follower;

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
        $this->follower = $data['follower'] ?? null;
        return true;
    }
}
