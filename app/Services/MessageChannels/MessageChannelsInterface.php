<?php

namespace App\Services\MessageChannels;

interface MessageChannelsInterface
{
    public function removeUserFromGroup(string $group_id, string $user_id);

    public function createInviteLink(string $group_id);
}
