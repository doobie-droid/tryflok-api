<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class AddPaymentAccountDTO extends DTOAbstract implements DTOInterface
{   
    public $provider;
    public $identifier;
    public $country_code;
    public $currency_code;
    public $bank_code;
    public $bank_name;
    public $branch_code;
    public $branch_name;


    protected function configureValidatorRules(): array
    {
        return [
            'provider' => ['required', 'string', 'in:manual,flutterwave'],
            'identifier' => ['required', 'string'],
            'country_code' => ['required', 'string'],
            'currency_code' => ['required', 'string'],
            'bank_code' => ['string', 'required_if:provider,flutterwave'],
            'bank_name' => ['string', 'required_if:provider,flutterwave,manual'],
            'branch_code' => ['string', 'required_if:country_code,GH,UG,TZ'],
            'branch_name' => ['string','required_if:country_code,GH,UG,TZ'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->provider = $data['provider'] ?? null;
        $this->identifier = $data['identifier'] ?? null;
        $this->country_code = $data['country_code'] ?? null;
        $this->currency_code = $data['currency_code'] ?? null;
        $this->bank_code = $data['bank_code'] ?? null;
        $this->bank_name = $data['bank_name'] ?? null;
        $this->branch_code = $data['branch_code'] ?? null;
        $this->branch_name = $data['branch_name'] ?? null;
        return true;
    }
}
