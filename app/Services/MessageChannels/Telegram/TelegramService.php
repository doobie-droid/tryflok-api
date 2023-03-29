<?php

namespace App\Services\MessageChannels\Telegram;

use App\Services\MessageChannels\Telegram\TelegramClient as Telegram;
use Illuminate\Support\Facades\Log;

class TelegramService implements MessageChannelsInterface
{
    protected $driver;

    public function __construct()
    {
        if (config('app.env') == 'testing') {
            $this->driver = new Test;
        } else {
            $this->driver = new Telegram;
        }
    }
 
    public function sendMessage(string $chat_id, string $text): \stdClass
    {
        return $this->driver->sendMessage($chat_id, $text);
    }
}