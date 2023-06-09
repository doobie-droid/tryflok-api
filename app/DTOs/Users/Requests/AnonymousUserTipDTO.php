<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class AnonymousUserTipDTO extends DTOAbstract implements DTOInterface
{   
    public $email;
    public $id;
    public $provider;
    public $provider_response;
    public $amount_in_cents;
    public $expected_flk_amount;
    public $originating_content_id;
    public $originating_client_source;
    public $originating_currency;
    public $tip_frequency;

    protected function configureValidatorRules(): array
    {
        return [
            'id' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'provider' => ['required', 'string', 'in:flutterwave,stripe'],
            'provider_response' => ['required'],
            'provider_response.transaction_id' => ['required_if:provider,flutterwave'],
            'provider_response.id' => ['required_if:provider,stripe', 'string'],
            'amount_in_cents' => ['required_if:provider,stripe', 'integer'],
            'expected_flk_amount' => ['required', 'integer', 'min:1'],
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
        $this->email = $data['email'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->provider = $data['provider'] ?? null;
        $this->provider_response = $data['provider_response'] ?? null;
        $this->amount_in_cents = $data['amount_in_cents'] ?? null;
        $this->expected_flk_amount = $data['expected_flk_amount'] ?? null;
        $this->originating_content_id = $data['originating_content_id'] ?? null;
        $this->originating_client_source = $data['originating_client_source'] ?? null;
        $this->originating_currency = $data['originating_currency'] ?? null;
        $this->tip_frequency = $data['tip_frequency'] ?? null;
        return true;
    }
}
