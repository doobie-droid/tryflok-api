<?php

namespace App\Services\MessageChannels\WhatsApp;

use App\Services\MessageChannels\MessageChannelsInterface;
use App\Services\MessageChannels\WhatsApp\Client;
use App\Services\MessageChannels\WhatsApp\TestClient;



class Service implements MessageChannelsInterface
{

    protected $driver;

    public function __construct()
    {
        $this->driver = new Client;
        // if (config('app.env') == 'testing') {
        //     $this->driver = new TestClient;
        // } else {
        //     $this->driver = new Client;
        // }
    }

    public function sendMessageToUser(string $phone_number, string $body)
    {
        return $this->driver->sendMessageToUser($phone_number, $body);
    }
    public function addUserToChannel()
    {
        return 'User has been added to channel';
    }

    public function removeUserFromChannel()
    {
        return 'User has been removed from channel';
    }
}
