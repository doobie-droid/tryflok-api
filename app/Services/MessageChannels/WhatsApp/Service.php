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
}
