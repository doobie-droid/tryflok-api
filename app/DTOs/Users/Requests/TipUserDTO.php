<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class TipUserDTO extends DTOAbstract implements DTOInterface
{   
    public $id;
    public $amount_in_flk;
    public $originating_content_id;
    public $originating_client_source;
    public $originating_currency;
    public $tip_frequency;

    protected function configureValidatorRules(): array
    {
        return [
            'amount_in_flk' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'id' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
            'originating_content_id' => ['sometimes', 'nullable', 'string', 'exists:contents,id,deleted_at,NULL'],
            'originating_client_source' => ['sometimes', 'nullable', 'string', 'in:web,ios,android'],
            'originating_currency' => ['sometimes', 'nullable', 'string'],
            'tip_frequency' => ['sometimes', 'nullable', 'string', 'in:one-off,daily,weekly,monthly'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->id = $data['id'] ?? null;
        $this->amount_in_flk = $data['amount_in_flk'] ?? null;
        $this->originating_content_id = $data['originating_content_id'] ?? null;
        $this->originating_client_source = $data['originating_client_source'] ?? null;
        $this->originating_currency = $data['originating_currency'] ?? null;
        $this->tip_frequency = $data['tip_frequency'] ?? null;
        return true;
    }
}
