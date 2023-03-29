<?php

namespace App\Services\MessageChannels\WhatsApp;

use App\Services\API;


class WhatsAppClient extends API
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

    public function sendMessageToUser(string $phone_number)
    {
        $payload = [
            "messaging_product" => "whatsapp",
            "recipient_type" => "individual",
            "to" => $phone_number,
            "type" => "template",
            "template" => [
                "name" => "hello_world",
                "language" => [
                    "code" => "en_US"
                ],
            ]
        ];

        return $this->_post("{$this->version}/{$this->phone_id}/media", $payload);
    }
}
