<?php

namespace App\Services\MessageChannels;

interface MessageChannelsInterface
{
    public function sendMessageToUser(string $phone_number, string $body);
    public function addUserToChannel();
    public function removeUserFromChannel();
}
