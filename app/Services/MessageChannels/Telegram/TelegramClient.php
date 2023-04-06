<?php 

namespace App\Services\MessageChannels\Telegram;

use App\Services\API;
use GuzzleHttp\ClientException;
use GuzzleHttp\Middleware;
use Psr\Http\Message\RequestInterface;
use Illuminate\Support\Facades\Log;

class TelegramClient extends API
{
    protected $bot_token;

    public function __construct()
    {
        $this->bot_token = config('messageChannels.providers.telegram.bot_token');
    }

    public function baseUrl(): string
    {
        return "https://api.telegram.org/bot{$this->bot_token}/";   
    }

    public function getUpdates(): \stdClass
    {
        return $this->_post('getUpdates');
    }

    public function sendMessage(string $chat_id, string $text): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'text' => $text,
        ];
        return $this->_post('sendMessage', $data);
    }

    public function setChatDescription(string $chat_id, string $description): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'description' => $description,
        ];
        return $this->_post('setChatDescription', $data);
    }

    // public function addChatMember(string $chat_id, string $user_id): \stdClass
    // {
    //     $data = [
    //         'chat_id' => $chat_id,
    //         'user_id' => $user_id,
    //     ];
    //     return $this->_post('addChatMember', $data);
    // }

    public function kickChatMember(string $chat_id, string $user_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'user_id' => $user_id,
        ];
        return $this->_post('kickChatMember', $data);
    }

    public function banChatMember(string $chat_id, string $user_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'user_id' => $user_id,
        ];
        return $this->_post('banChatMember', $data);
    }

    public function unbanChatMember(string $chat_id, string $user_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'user_id' => $user_id,
        ];
        return $this->_post('unbanChatMember', $data);
    }

    public function forwardMessage(string $chat_id, string $from_chat_id, string $message_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'from_chat_id' => $from_chat_id,
            'message_id' => $message_id,
        ];
        return $this->_post('forwardMessage', $data);
    }

    public function copyMessage(string $chat_id, string $from_chat_id, string $message_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'from_chat_id' => $from_chat_id,
            'message_id' => $message_id,
        ];
        return $this->_post('copyMessage', $data);
    }

    public function sendPhoto(string $chat_id, string $photo): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'photo' => $photo,
        ];
        return $this->_post('sendPhoto', $data);
    }

    public function sendAudio(string $chat_id, string $audio): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'audio' => $audio,
        ];
        return $this->_post('sendAudio', $data);
    }

    public function sendDocument(string $chat_id, string $document): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'document' => $document,
        ];
        return $this->_post('sendDocument', $data);
    }

    public function sendVideo(string $chat_id, string $video): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'video' => $video,
        ];
        return $this->_post('sendVideo', $data);
    }

    public function sendAnimation(string $chat_id, string $animation): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'animation' => $animation,
        ];
        return $this->_post('sendAnimation', $data);
    }

    public function sendVoice(string $chat_id, string $voice): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'voice' => $voice,
        ];
        return $this->_post('sendVoice', $data);
    }

    public function sendVoiceNote(string $chat_id, $voice_note): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'voice_note' => $voice_note,
        ];
        return $this->_post('sendVoiceNote', $data);
    }

    public function sendContact(string $chat_id, string $phone_number, string $first_name): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'phone_number' => $phone_number,
            'first_name' => $first_name,
        ];
        return $this->_post('sendContact', $data);
    }

    public function restrictChatMember(string $chat_id, string $user_id, string $permissions): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'user_id' => $user_id,
            'permissions' => $permissions,
        ];
        return $this->_post('restrictChatMember', $data);
    }

    public function promoteChatMember(string $chat_id, string $user_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'user_id' => $user_id,
        ];
        return $this->_post('promoteChatMember', $data);
    }

    public function createChatInviteLink(string $chat_id, string $member_limit): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'member_limit' => $member_limit,
        ];
        return $this->_post('createChatInviteLink', $data);
    }

    public function approveChatJoinRequest(string $chat_id, string $user_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'user_id' => $user_id,
        ];
        return $this->_post('approveChatJoinRequest', $data);
    }

    public function declineChatJoinRequest(string $chat_id, string $user_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'user_id' => $user_id,
        ];
        return $this->_post('declineChatJoinRequest', $data);
    }

    public function setChatPhoto(string $chat_id, $photo): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'photo' => $photo,
        ];
        return $this->_post('setChatPhoto', $data);
    }

    public function deleteChatPhoto(string $chat_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
        ];
        return $this->_post('deleteChatPhoto', $data);
    }

    public function setChatTitle(string $chat_id, string $title): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'title' => $title,
        ];
        return $this->_post('setChatTitle', $data);
    }

    public function leaveChat(string $chat_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
        ];
        return $this->_post('leaveChat', $data);
    }

    public function getChatAdministrators(string $chat_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
        ];
        return $this->_post('getChatAdministrators', $data);
    }

    public function deleteMessage(string $chat_id, string $message_id): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'message_id' => $message_id,
        ];
        return $this->_post('deleteMessage', $data);
    }

    public function sendSticker(string $chat_id, string $sticker): \stdClass
    {
        $data = [
            'chat_id' => $chat_id,
            'send_sticker' => $sticker,
        ];
        return $this->_post('sendSticker', $data);
    }

    protected function setupStackHeaders($stack)
    {
        $stack->push(Middleware::mapRequest(function (RequestInterface $request) {
            $request = $request->withHeader('Content-Type', 'application/json');
            return $request;
        }));

        return $stack;
    }
}