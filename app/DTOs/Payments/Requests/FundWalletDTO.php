<?php

namespace App\DTOs\Payments\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Fund wallet",
 *      description="Fund wallet request",
 *      type="object",
 *      schema="FundWalletRequest"
 * )
 */
class FundWalletDTO extends DTOAbstract implements DTOInterface
{   
    /**
     *username of the user
     * @var string
     * @OA\Property()
     */
    public $username;

     /**
     *payment provider of the transaction
     * @var string
     * @OA\Property()
     */
    public $provider;

     /**
     *payment provider response of the transaction
     * @var string
     * @OA\Property()
     */
    public $provider_response;

    /**
     *amount in cents
     * @var string
     * @OA\Property()
     */
    public $amount_in_cents;

    /**
     *amount in flk cowries
     * @var string
     * @OA\Property()
     */
    public $expected_flk_amount;

    /**
     *fund type, either tip or self
     * @var string
     * @OA\Property()
     */
    public $fund_type;

    /**
     *funder name
     * @var string
     * @OA\Property()
     */
    public $funder_name;

    /**
     *fund note
     * @var string
     * @OA\Property()
     */
    public $fund_note;

     /**
     *originating content Id
     * @var string
     * @OA\Property()
     */
    public $originating_content_id;

    /**
     *originating client source
     * @var string
     * @OA\Property()
     */
    public $originating_client_source;

    /**
     *originating currentcy
     * @var string
     * @OA\Property()
     */
    public $originating_currency;

    protected function configureValidatorRules(): array
    {
        return [
            'username' => ['sometimes', 'string',],
            'provider' => ['required', 'string', 'in:flutterwave,apple,stripe'],
            'provider_response' => ['required'],
            'provider_response.product_id' => ['required_if:provider,apple'],
            'provider_response.receipt_data' => ['required_if:provider,apple', 'string'],
            'provider_response.transaction_id' => ['required_if:provider,flutterwave'],
            'provider_response.id' => ['required_if:provider,stripe', 'string'],
            'amount_in_cents' => ['required_if:provider,stripe', 'integer'],
            'expected_flk_amount' => ['required', 'integer', 'min:1'],
            'fund_type' => ['sometimes', 'string', 'in:tip,self'],
            'funder_name' => ['sometimes', 'nullable', 'string'],
            'fund_note' => ['sometimes', 'nullable', 'string', 'max: 300'],
            'originating_content_id' => ['sometimes', 'nullable', 'string', 'exists:contents,id,deleted_at,NULL'],
            'originating_client_source' => ['sometimes', 'nullable', 'string', 'in:web,ios,android'],
            'originating_currency' => ['sometimes', 'nullable', 'string']
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->username = $data['username'] ?? null;
        $this->provider = $data['provider'] ?? null;
        $this->provider_response = $data['provider_response'] ?? null;
        $this->amount_in_cents = $data['amount_in_cents'] ?? null;
        $this->expected_flk_amount = $data['expected_flk_amount'] ?? null;
        $this->fund_type = $data['fund_type'] ?? null;
        $this->funder_name = $data['funder_name'] ?? null;
        $this->fund_note = $data['fund_note'] ?? null;
        $this->originating_content_id = $data['originating_content_id'] ?? null;
        $this->originating_client_source = $data['originating_client_source'] ?? null;
        $this->originating_currency = $data['originating_currency'] ?? null;
        return true;
    }
}
