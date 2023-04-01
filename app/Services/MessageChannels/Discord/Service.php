<?php

namespace App\Services\MessageChannels\Discord;

use App\Services\MessageChannels\MessageChannelsInterface;
use App\Services\MessageChannels\Discord\Client as Discord;
use App\Services\MessageChannels\Discord\TestClient as Test;



class Service implements MessageChannelsInterface
{

    protected $driver;

    public function __construct()
    {
        $this->driver = new Discord;
        // if (config('app.env') == 'testing') {
        //     $this->driver = new Discord;
        // } else {
        //     $this->driver = new Test;
        // }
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
