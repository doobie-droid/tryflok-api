<?php

namespace App\DTOs\Payments\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class MakeAnonymousPurchaseDTO extends DTOAbstract implements DTOInterface
{   
    public $email;
    public $name;
    public $items;
    public $provider;
    public $provider_response;
    public $amount_in_cents;


    protected function configureValidatorRules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'name' => ['required', 'string'],
            'items' => ['required'],
            'items.*.id' => ['required', 'string' ],
            'items.*.type' => ['required', 'string', 'in:collection,content'],
            'items.*.price_amount' => ['required', 'numeric', 'min:0'],
            'items.*.price_id' => ['required', 'string','exists:prices,id'],
            'items.*.price_interval' => ['required', 'string', 'in:monthly,one-off'],
            'items.*.price_interval_amount' => ['required','min:1', 'max:1', 'numeric', 'integer'],
            'items.*.number_of_tickets' => ['sometimes', 'nullable', 'min:1', 'integer'],
            'provider' => ['required', 'string', 'in:flutterwave,stripe'],
            'provider_response' => ['required'],
            'provider_response.transaction_id' => ['required_if:provider,flutterwave'],
            'provider_response.id' => ['required_if:provider,stripe', 'string'],
            'amount_in_cents' => ['required_if:provider,stripe', 'integer'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->email = $data['email'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->items = $data['items'] ?? null;
        $this->provider = $data['provider'] ?? null;
        $this->provider_response = $data['provider_response'] ?? null;
        $this->amount_in_cents = $data['amount_in_cents'] ?? null;
        return true;
    }
}
