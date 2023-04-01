<?php

namespace App\Services\MessageChannels;

interface MessageChannelsInterface
{

    // public function getChannel(string $channel_id);

    public function addUserToChannel(string $channel_id, string $user_id, string $user_access_token);

    public function removeUserFromChannel(string $channel_id, string $user_id);

    public function banUserFromChannel(string $channel_id, string $user_id);

    public function removeUserChannelBan(string $channel_id, string $user_id);

    public function sendMessageToChannel(string $channel_id, string $content);

    public function makeUserChannelAdmin(string $channel_id, string $user_id, string $role_id);
}
