<?php

namespace App\Services\MessageChannels\Telegram;

use App\Services\MessageChannels\Telegram\TelegramClient as Telegram;
use Illuminate\Support\Facades\Log;
use App\Services\MessageChannels\MessageChannelsInterface;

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

    public function getUpdates(): \stdClass
    {
        return $this->driver->getUpdates();
    }

    public function setChatDescription(string $chat_id, string $description): \stdClass
    {
        return $this->driver->setChatDescription($chat_id, $description);
    }

    // public function addChatMember(string $chat_id, string $user_id): \stdClass
    // {
    //     return $this->driver->addChatMember($chat_id, $user_id);
    // }

    public function kickChatMember(string $chat_id, string $user_id): \stdClass
    {
        return $this->driver->kickChatMember($chat_id, $user_id);
    }

    public function banChatMember(string $chat_id, string $user_id): \stdClass
    {
        return $this->driver->banChatMember($chat_id, $user_id);
    }

    public function unbanChatMember(string $chat_id, string $user_id): \stdClass
    {
        return $this->driver->unbanChatMember($chat_id, $user_id);
    }

    public function forwardMessage(string $chat_id, string $from_chat_id, string $message_id): \stdClass
    {
        return $this->driver->forwardMessage($chat_id, $from_chat_id, $message_id);
    }

    public function copyMessage(string $chat_id, string $from_chat_id, string $message_id): \stdClass
    {
        return $this->driver->copyMessage($chat_id, $from_chat_id, $message_id);
    }

    public function sendPhoto(string $chat_id, string $photo): \stdClass
    {
        return $this->driver->sendPhoto($chat_id, $photo);
    }

    public function sendAudio(string $chat_id, string $audio): \stdClass
    {
        return $this->driver->sendAudio($chat_id, $audio);
    }

    public function sendDocument(string $chat_id, string $document): \stdClass
    {
        return $this->driver->sendDocument($chat_id, $document);
    }

    public function sendVideo(string $chat_id, string $video): \stdClass
    {
        return $this->driver->sendVideo($chat_id, $video);
    }

    public function sendAnimation(string $chat_id, string $animation): \stdClass
    {
        return $this->driver->sendAnimation($chat_id, $animation);
    }

    public function sendVoice(string $chat_id, string $voice): \stdClass
    {
        return $this->driver->sendVoice($chat_id, $voice);
    }

    public function sendVoiceNote(string $chat_id, $voice_note): \stdClass
    {
        return $this->driver->sendVoiceNote($chat_id, $voice_note);
    }

    public function sendContact(string $chat_id, string $phone_number, string $first_name): \stdClass
    {
        return $this->driver->sendContact($chat_id, $phone_number, $first_name);
    }

    public function restrictChatMember(string $chat_id, string $user_id, string $permissions): \stdClass
    {
        return $this->driver->restrictChatMember($chat_id, $user_id, $permissions);
    }

    public function promoteChatMember(string $chat_id, string $user_id): \stdClass
    {
        return $this->driver->promoteChatMember($chat_id, $user_id);
    }

    public function createChatInviteLink(string $chat_id, string $member_limit): \stdClass
    {
        return $this->driver->createChatInviteLink($chat_id, $member_limit);
    }

    public function approveChatJoinRequest(string $chat_id, string $user_id): \stdClass
    {
        return $this->driver->approveChatJoinRequest($chat_id, $user_id);
    }

    public function declineChatJoinRequest(string $chat_id, string $user_id): \stdClass
    {
        return $this->driver->declineChatJoinRequest($chat_id, $user_id);
    }

    public function setChatPhoto(string $chat_id, $photo): \stdClass
    {
        return $this->driver->setChatPhoto($chat_id, $photo);
    }

    public function deleteChatPhoto(string $chat_id): \stdClass
    {
        return $this->driver->deleteChatPhoto($chat_id);
    }

    public function setChatTitle(string $chat_id, string $title): \stdClass
    {
        return $this->driver->setChatTitle($chat_id, $title);
    }

    public function leaveChat(string $chat_id): \stdClass
    {
        return $this->driver->leaveChat($chat_id);
    }

    public function getChatAdministrators(string $chat_id): \stdClass
    {
        return $this->driver->getChatAdministrators($chat_id);
    }

    public function deleteMessage(string $chat_id, string $message_id): \stdClass
    {
        return $this->driver->deleteMessage($chat_id, $message_id);
    }

    public function sendSticker(string $chat_id, string $sticker): \stdClass
    {
        return $this->driver->sendSticker($chat_id, $sticker);
    }
}