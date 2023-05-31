<?php

namespace App\DTOs\MessageChannels\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Subscribe To Message Channel",
 *      description="Subscribe to message channel request",
 *      type="object",
 *      schema="SubscribeToMessageChannel"
 * )
 */
class SubscribeToMessageChannelDTO extends DTOAbstract implements DTOInterface
{
   
    public $name;
    public $phone_number;
    public $email;
    public $provider;
    public $provider_response;
    public $amount_in_cents;
    public $channel_user_id;
    public $channel_provider;
    public $auto_renew;
    public $items;    

    protected function configureValidatorRules(): array
    {
        return [
            'name' => ['required', 'string'],
            'phone_number' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255', 'confirmed'],
            'provider' => ['required', 'string', 'in:flutterwave,stripe,wallet'],
            'provider_response' => ['required_if:provider,flutterwave,stripe'],
            'provider_response.transaction_id' => ['required_if:provider,flutterwave'],
            'provider_response.id' => ['required_if:provider,stripe', 'string'],
            'amount_in_cents' => ['required_if:provider,stripe', 'integer'],
            'channel_user_id' => ['required_if:channel_provider,telegram,discord', 'string'],
            'channel_provider' => ['required', 'string', 'in:telegram,discord'],
            'auto_renew' => ['required', 'string', 'in:yes,no'],
            'items' => ['required'],
            'items.*.id' => ['required', 'string', 'exists:message_channels,id,deleted_at,NULL'],
            'items.*.price_amount' => ['required', 'numeric', 'min:0'],
            'items.*.price_id' => ['required', 'string', 'exists:prices,id'],
            'items.*.price_interval' => ['required', 'string', 'in:monthly,one-off'],
            'items.*.price_interval_amount' => ['required', 'min:1', 'max:1', 'numeric', 'integer'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    { 
        $this->items = $data['items'] ?? null;
        $this->auto_renew = $data['auto_renew'] ?? null;
        $this->channel_provider = $data['channel_provider'] ?? null;
        $this->channel_user_id = $data['channel_user_id'] ?? null;
        $this->amount_in_cents = $data['amount_in_cents'] ?? null;
        $this->provider_response = $data['provider_response'] ?? null;
        $this->provider = $data['provider'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->phone_number = $data['phone_number'] ?? null;
        $this->name = $data['name'] ?? null;
        return true;
    }
}
