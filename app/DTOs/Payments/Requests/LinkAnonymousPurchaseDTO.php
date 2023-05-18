<?php

namespace App\DTOs\Payments\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class LinkAnonymousPurchaseDTO extends DTOAbstract implements DTOInterface
{   
    public $access_tokens;

    protected function configureValidatorRules(): array
    {
        return [
            'access_tokens' => ['required'],
            'access_tokens.*.access_token' => ['required', 'string', 'exists:anonymous_purchases,access_token'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->access_tokens = $data['access_tokens'] ?? null;
        return true;
    }
}
