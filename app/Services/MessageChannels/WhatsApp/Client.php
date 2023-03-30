<?php

namespace App\Services\MessageChannels\WhatsApp;

use App\Services\API;


class Client extends API
{
    public $version;
    public $phone_id;

    public function __construct()
    {
        $this->version = 'v16.0';
        $this->secret = config('messagechannels.providers.whatsapp.bearer_token');
        $this->phone_id = config('messagechannels.providers.whatsapp.phone_id');
    }

    public function baseUrl(): string
    {
        return 'https://graph.facebook.com/';
    }

    public function sendMessageToUser(string $phone_number, string $body)
    {


        $payload = [
            "messaging_product" => "whatsapp",
            "to" => $phone_number,
            "text" => [
                "body" => $body,

            ]
        ];

        return $this->_post("{$this->version}/{$this->phone_id}/media", $payload);
    }
}
