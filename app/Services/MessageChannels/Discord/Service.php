<?php

namespace App\Services\MessageChannels\Discord;

use App\Services\MessageChannels\MessageChannelsInterface;
use App\Services\MessageChannels\Discord\Client as Discord;
use App\Services\MessageChannels\Discord\TestClient as Test;
use PhpParser\Node\Stmt\Return_;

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

    // public function getChannel(string $channel_id): \stdClass
    // {
    //     return $this->driver->getGuild($channel_id);
    // }

    public function getAccessToken(string $code): \stdClass
    {
        return $this->driver->getAccessToken($code);
    }

    public function getUserId(string $access_token): \stdClass
    {
        return $this->driver->getUserId($access_token);
    }
    public function createChannel(string $channel_id, string $name): \stdClass
    {
        return $this->driver->createChannel($channel_id, $name);
    }

    public function addUserToChannel(string $channel_id, string $user_id, string $user_access_token): \stdClass
    {
        return $this->driver->addGuildMember($channel_id, $user_id, $user_access_token);
    }

    public function removeUserFromChannel(string $channel_id, string $user_id): \stdClass
    {
        return $this->driver->removeGuildMember($channel_id, $user_id);
    }

    public function banUserFromChannel(string $channel_id, string $user_id): \stdClass
    {
        return $this->driver->banGuildMember($channel_id, $user_id);
    }

    public function removeUserChannelBan(string $channel_id, string $user_id): \stdClass
    {
        return $this->driver->unbanGuildMember($channel_id, $user_id);
    }

    public function sendMessageToChannel(string $channel_id, string $content): \stdClass
    {
        return $this->driver->sendMessageToChannel($channel_id, $content);
    }

    public function makeUserChannelAdmin(string $channel_id, string $user_id, string $role_id = '8'): \stdClass
    {
        return $this->driver->addRoleToGuildMember($channel_id, $user_id, $role_id);
    }
}
