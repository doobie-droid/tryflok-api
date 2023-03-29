<?php

namespace App\Services\MessageChannels\WhatsApp;

use App\Services\MessageChannels\MessageChannelsInterface;
use App\Services\MessageChannels\WhatsApp\WhatsAppClient;
use App\Services\MessageChannels\WhatsApp\WhatsAppTestClient;



abstract class WhatsAppService implements MessageChannelsInterface
{

    protected $driver;

    public function __construct()
    {
        $this->driver = new WhatsAppClient;
        // if (config('app.env') == 'testing') {
        //     $this->driver = new WhatsAppTestClient;
        // } else {
        //     $this->driver = new WhatsAppClient;
        // }
    }

    public function sendMessageToUser(string $phoneNumber)
    {
        return $this->driver->sendMessageToUser($phoneNumber);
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
