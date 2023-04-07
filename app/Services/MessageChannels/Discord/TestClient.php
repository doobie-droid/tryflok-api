<?php

namespace App\Services\MessageChannels\Discord;


use Illuminate\Support\Facades\Cache;


class TestClient
{
    protected $base_url;

    public function __construct()
    {
        $this->base_url = 'https://discord.com/api/';
    }

    public function getAccessToken(string $code): \stdClass
    {
        $key = "{$this->base_url}oauth2/token";

        return $this->retrieveDataFromCache($key);
    }

    public function getUserId(string $user_access_token): \stdClass
    {

        $key = "{$this->base_url}users/@me";

        return $this->retrieveDataFromCache($key);
    }

    public function sendMessageToChannel(string $channel_id, string $text): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}/messages";

        return $this->retrieveDataFromCache($key);
    }


    public function deleteMessage(string $channel_id, string $message_id): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}/messages/{$message_id}";

        return $this->retrieveDataFromCache($key);
    }

    public function deleteAllMessages(string $channel_id): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}/messages/bulk-delete";
        return $this->retrieveDataFromCache($key);
    }


    public function getGuild(string $guild_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function changeGuildName(string $guild_id, string $new_name): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function changeGuildDescription(string $guild_id, string $new_description): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function deleteGuild(string $guild_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function addGuildMember(string $guild_id, string $user_id, string $user_access_token): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/members/{$user_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function removeGuildMember(string $guild_id, string $user_id)
    {
        $key = "{$this->base_url}guilds/{$guild_id}/members/{$user_id}";
        $response = $this->retrieveDataFromCache($key);
        $arr = (array)$response;

        if (!$arr) {
            return response()->json(['status_code' => 204])->getData();
        }
        return response()->json(['status_code' => 400])->getData();
    }


    public function banGuildMember(string $guild_id, string $user_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/bans/{$user_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function unbanGuildMember(string $guild_id, string $user_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/bans/{$user_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function getGuildRoles(string $guild_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/roles";
        return $this->retrieveDataFromCache($key);
    }

    public function createSuperAdministratorRole(string $guild_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/roles";
        return $this->retrieveDataFromCache($key);
    }

    public function createAdministratorRole(string $guild_id, string $permission_id = '1125495341079'): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/roles";
        return $this->retrieveDataFromCache($key);
    }

    public function editGuildRole(string $guild_id, string $role_id, string $name, string $permission_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/roles/{$role_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function addRoleToGuildMember(string $guild_id, string $user_id, string $role_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/members/{$user_id}/roles/{$role_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function removeRoleFromGuildMember(string $guild_id, string $user_id, string $role_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/members/{$user_id}/roles/{$role_id}";
        return $this->retrieveDataFromCache($key);
    }


    public function getChannel(string $channel_id): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function getAllChannels(string $guild_id)
    {

        $key = "{$this->base_url}guilds/{$guild_id}/channels";
        return $this->retrieveDataFromCache($key);
    }

    public function createChannel(string $guild_id, string $name): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/channels";
        return $this->retrieveDataFromCache($key);
    }
    public function editChannelName(string $channel_id, string $new_name): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function deleteChannel(string $channel_id): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function addChannelMember(string $channel_id, string $user_id, string $user_access_token): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}/recipients/{$user_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function removeChannelMember(string $channel_id, string $user_id): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}/recipients/{$user_id}";
        return $this->retrieveDataFromCache($key);
    }



    public function forwardMessage(string $channel_id, string $message_id): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}/messages/{$message_id}/crosspost";
        return $this->retrieveDataFromCache($key);
    }


    public function pinMessageInChannel(string $channel_id, string $message_id): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}/pins/{$message_id}";
        return $this->retrieveDataFromCache($key);
    }


    public function unpinMessageInChannel(string $channel_id, string $message_id): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}/pins/{$message_id}";
        return $this->retrieveDataFromCache($key);
    }

    public function getScheduledEvents(string $guild_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/scheduled-events";
        return $this->retrieveDataFromCache($key);
    }

    public function createScheduledEvents(string $guild_id): \stdClass
    {
        $key = "{$this->base_url}guilds/{$guild_id}/scheduled-events";
        return $this->retrieveDataFromCache($key);
    }


    public function getChannelInvites(string $channel_id): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}/invites";
        return $this->retrieveDataFromCache($key);
    }

    public function createChannelInvite(string $channel_id, int $expires_after_in_hrs = 24, int $max_number_of_uses = 1): \stdClass
    {
        $key = "{$this->base_url}channels/{$channel_id}/invites";
        return $this->retrieveDataFromCache($key);
    }

    public function deleteChannelInvite(string $invite_code): \stdClass
    {
        $key = "{$this->base_url}invites/{$invite_code}";
        return $this->retrieveDataFromCache($key);
    }


    private function retrieveDataFromCache(string $url)
    {


        $response = json_decode((string) Cache::get($url), true);

        return response()->json($response)->getData();
    }
}
