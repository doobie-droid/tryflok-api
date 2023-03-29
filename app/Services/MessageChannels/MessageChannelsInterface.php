<?php

namespace App\Services\MessageChannels;

interface MessageChannelsInterface
{
    public function sendMessageToUser(string $phoneNumber);
    public function addUserToChannel();
    public function removeUserFromChannel();
}
