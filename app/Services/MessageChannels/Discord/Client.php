<?php

namespace App\Services\MessageChannels\Discord;

use App\Services\API;
use GuzzleHttp\Middleware;
use Psr\Http\Message\RequestInterface;


class Client extends API
{

    //Note : In discord, a server is referred to as a guild and in those guilds/servers, they exist channels
    public function __construct()
    {
        $this->secret = config('messageChannels.providers.discord.bot_token');
    }

    public function baseUrl(): string
    {
        return "https://discord.com/api/";
    }

    public function sendMessageToChannel(string $channel_id, string $text): \stdClass
    {
        $data = [
            "content" => $text
        ];

        return $this->_post("channels/{$channel_id}/messages", $data);
    }

    public function deleteMessage(string $channel_id, string $message_id): \stdClass
    {
        return $this->_delete("channels/{$channel_id}/messages/{$message_id}");
    }

    public function deleteAllMessages(string $channel_id): \stdClass
    {
        return $this->_delete("channels/{$channel_id}/messages/bulk-delete");
    }


    public function getGuild(string $guild_id): \stdClass
    {
        return $this->_get("guilds/{$guild_id}");
    }

    public function changeGuildName(string $guild_id, string $new_name): \stdClass
    {
        $data = [
            "name" => $new_name
        ];

        return $this->_patch("guilds/{$guild_id}", $data);
    }

    public function changeGuildDescription(string $guild_id, string $new_description): \stdClass
    {
        $data = [
            "description" => $new_description
        ];
        return $this->_patch("guilds/{$guild_id}", $data);
    }

    public function deleteGuild(string $guild_id): \stdClass
    {
        return $this->_delete("guilds/{$guild_id}");
    }

    public function addGuildMember(string $guild_id, string $user_id, string $user_access_token): \stdClass
    {

        $data = [
            'access_token' => $user_access_token,
        ];

        return $this->_put("guilds/{$guild_id}/members/{$user_id}", $data);
    }

    public function removeGuildMember(string $guild_id, string $user_id): \stdClass
    {

        return $this->_delete("guilds/{$guild_id}/members/{$user_id}");
    }


    public function banGuildMember(string $guild_id, string $user_id): \stdClass
    {
        return $this->_put("guilds/{$guild_id}/bans/{$user_id}");
    }

    public function unbanGuildMember(string $guild_id, string $user_id): \stdClass
    {

        return $this->_delete("guilds/{$guild_id}/bans/{$user_id}");
    }

    public function getGuildRoles(string $guild_id): \stdClass
    {
        return $this->_get("guilds/{$guild_id}/roles");
    }

    public function createSuperAdministratorRole(string $guild_id): \stdClass
    {
        $data = [
            "name" => "super_administrator",
            "hoist" => true,
            "permissions" => 8
        ];
        return $this->_post("guilds/{$guild_id}/roles", $data);
    }

    public function createAdministratorRole(string $guild_id, string $permission_id = '1125495341079'): \stdClass
    {
        //this administrator would be able to manage
        $data = [
            "name" => "administrator",
            "hoist" => true,
            "permissions" => $permission_id
        ];
        return $this->_post("guilds/{$guild_id}/roles", $data);
    }

    public function editGuildRole(string $guild_id, string $role_id, string $name, string $permission_id): \stdClass
    {
        $data = [
            "name" => $name,
            "permission_id" => $permission_id
        ];
        return $this->_patch("guilds/{$guild_id}/roles/{$role_id}", $data);
    }

    public function addRoleToGuildMember(string $guild_id, string $user_id, string $role_id): \stdClass
    {
        return $this->_put("guilds/{$guild_id}/members/{$user_id}/roles/{$role_id}");
    }

    public function removeRoleFromGuildMember(string $guild_id, string $user_id, string $role_id): \stdClass
    {
        return $this->_delete("guilds/{$guild_id}/members/{$user_id}/roles/{$role_id}");
    }


    public function getChannel(string $channel_id): \stdClass
    {
        return $this->_get("channels/{$channel_id}");
    }

    public function createChannel(string $guild_id, string $name): \stdClass
    {
        $data = [
            "name" => $name
        ];
        return $this->_post("guilds/{$guild_id}/channels", $data);
    }
    public function editChannelName(string $channel_id, string $new_name): \stdClass
    {
        $data = [
            'name' => $new_name
        ];
        return $this->_patch("channels/{$channel_id}", $data);
    }

    public function deleteChannel(string $channel_id): \stdClass
    {
        return $this->_delete("channels/{$channel_id}");
    }

    public function addChannelMember(string $channel_id, string $user_id, string $user_access_token): \stdClass
    {
        $data = [
            'access_token' => $user_access_token,
        ];

        return $this->_put("channels/{$channel_id}/recipients/{$user_id}", $data);
    }

    public function removeChannelMember(string $channel_id, string $user_id): \stdClass
    {


        return $this->_delete("channels/{$channel_id}/recipients/{$user_id}");
    }



    public function forwardMessage(string $channel_id, string $message_id): \stdClass
    {

        return $this->_post("channels/{$channel_id}/messages/{$message_id}/crosspost");
    }


    public function pinMessageInChannel(string $channel_id, string $message_id): \stdClass
    {
        return $this->_put("channels/{$channel_id}/pins/{$message_id}");
    }


    public function unpinMessageInChannel(string $channel_id, string $message_id): \stdClass
    {
        return $this->_delete("channels/{$channel_id}/pins/{$message_id}");
    }

    public function getScheduledEvents(string $guild_id): \stdClass
    {
        return $this->_get("guilds/{$guild_id}/scheduled-events");
    }

    public function createScheduledEvents(string $guild_id): \stdClass
    {
        $data = [];
        return $this->_post("guilds/{$guild_id}/scheduled-events", $data);
    }


    public function getChannelInvites(string $channel_id): \stdClass
    {
        return $this->_get("channels/{$channel_id}/invites");
    }

    public function createChannelInvite(string $channel_id, int $expires_after_in_hrs = 24, int $max_number_of_uses = 0): \stdClass
    {
        $data = [
            "max_age" => $expires_after_in_hrs * 60 * 60,
            "max_uses" => $max_number_of_uses,

        ];
        return $this->_post("channels/{$channel_id}/invites", $data);
    }

    public function deleteChannelInvite(string $invite_code): \stdClass
    {
        return $this->_delete("invites/{$invite_code}");
    }

    protected function setupStackHeaders($stack)
    {
        $stack->push(Middleware::mapRequest(function (RequestInterface $request) {
            $request = $request->withHeader('Authorization', 'Bot ' . $this->secret);
            $request = $request->withHeader('Content-Type', 'application/json');
            return $request;
        }));

        return $stack;
    }
}
