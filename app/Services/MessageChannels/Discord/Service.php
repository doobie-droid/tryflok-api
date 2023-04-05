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

    public function getGroup(string $group_id): \stdClass
    {
        return $this->driver->getGuild($group_id);
    }

    public function getUserId(string $access_token): \stdClass
    {
        return $this->driver->getUserId($access_token);
    }

    public function getAllChannels(string $group_id): \stdClass
    {
        return $this->driver->getAllChannels($group_id);
    }
    public function createGroup(string $group_id, string $name): \stdClass
    {
        return $this->driver->createChannel($group_id, $name);
    }

    public function createGroupInvite(string $group_id, int $expires_after_in_hrs = 168, int $max_number_of_uses = 2)
    {
        return $this->driver->createChannelInvite($group_id, $expires_after_in_hrs, $max_number_of_uses);
    }

    public function addUserToGroup(string $group_id, string $user_id, string $user_access_token): \stdClass
    {
        return $this->driver->addGuildMember($group_id, $user_id, $user_access_token);
    }

    public function removeUserFromGroup(string $group_id, string $user_id): \stdClass
    {
        return $this->driver->removeGuildMember($group_id, $user_id);
    }

    public function banUserFromGroup(string $group_id, string $user_id): \stdClass
    {
        return $this->driver->banGuildMember($group_id, $user_id);
    }

    public function removeUserGroupBan(string $group_id, string $user_id): \stdClass
    {
        return $this->driver->unbanGuildMember($group_id, $user_id);
    }

    public function sendMessageToGroup(string $channel_id, string $content): \stdClass
    {
        return $this->driver->sendMessageToChannel($channel_id, $content);
    }

    public function makeUserChannelAdmin(string $group_id, string $user_id, string $role_id = '8'): \stdClass
    {
        return $this->driver->addRoleToGuildMember($group_id, $user_id, $role_id);
    }
}
