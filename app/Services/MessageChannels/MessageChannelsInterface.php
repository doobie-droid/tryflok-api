<?php 

namespace App\Services\MessageChannels;

interface MessageChannelsInterface
{
    public function addUserToChannel();
    public function removeUserFromChannel();
    public function sendMessage();
}