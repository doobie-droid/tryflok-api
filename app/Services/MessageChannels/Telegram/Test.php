<?php

namespace App\Services\MessageChannels\Telegram;

use Illuminate\Support\Facades\Cache;

class Test
{
    protected $base_url;
    protected $bot_token;

    public function __construct()
    {
        $this->bot_token = config('messageChannels.providers.telegram.bot_token');
        $this->base_url = "https://api.telegram.org/bot{$this->bot_token}";
    }

    public function sendMessage(string $chat_id, string $text): \stdClass
    {
        $key = "{$this->base_url}/sendMessage";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function getUpdates(): \stdClass
    {
        $key = "{$this->base_url}/getUpdates";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function clearUpdates($offset): \stdClass
    {
        $key = "{$this->base_url}/getUpdates";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function setChatDescription(string $chat_id, string $description): \stdClass
    {
        $key = "{$this->base_url}/setChatDescription";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }
    
    public function addChatMember(string $chat_id, string $user_id): \stdClass
    {
        $key = "{$this->base_url}/addChatMember";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function kickChatMember(string $chat_id, string $user_id): \stdClass
    {
        $key = "{$this->base_url}/kickChatMember";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function banChatMember(string $chat_id, string $user_id): \stdClass
    {
        $key = "{$this->base_url}/banChatMember";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function unbanChatMember(string $chat_id, string $user_id): \stdClass
    {
        $key = "{$this->base_url}/unbanChatMember";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function forwardMessage(string $chat_id, string $from_chat_id, string $message_id): \stdClass
    {
        $key = "{$this->base_url}/forwardMessage";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function copyMessage(string $chat_id, string $from_chat_id, string $message_id): \stdClass
    {
        $key = "{$this->base_url}/copyMessage";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function sendPhoto(string $chat_id, string $photo): \stdClass
    {
        $key = "{$this->base_url}/sendPhoto";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function sendAudio(string $chat_id, string $audio): \stdClass
    {
        $key = "{$this->base_url}/sendAudio";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function sendDocument(string $chat_id, string $document): \stdClass
    {
        $key = "{$this->base_url}/sendDocument";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function sendVideo(string $chat_id, string $video): \stdClass
    {
        $key = "{$this->base_url}/sendVideo";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function sendAnimation(string $chat_id, string $animation): \stdClass
    {
        $key = "{$this->base_url}/sendAnimation";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();   
    }

    public function sendVoice(string $chat_id, string $voice): \stdClass
    {
        $key = "{$this->base_url}/sendVoice";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();   
    }

    public function sendVoiceNote(string $chat_id, $voice_note): \stdClass
    {
        $key = "{$this->base_url}/sendVoiceNote";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData(); 
    }

    public function sendContact(string $chat_id, string $phone_number, string $first_name): \stdClass
    {
        $key = "{$this->base_url}/sendContact";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData(); 
    }

    public function restrictChatMember(string $chat_id, string $user_id, string $permissions): \stdClass
    {
        $key = "{$this->base_url}/restrictChatMember";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();    
    }

    public function promoteChatMember(string $chat_id, string $user_id): \stdClass
    {
        $key = "{$this->base_url}/promoteChatMember";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();   
    }

    public function createChatInviteLink(string $chat_id, string $member_limit): \stdClass
    {
        $key = "{$this->base_url}/createChatInviteLink";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();  
    }

    public function approveChatJoinRequest(string $chat_id, string $user_id): \stdClass
    {
        $key = "{$this->base_url}/approveChatJoinRequest";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();  
    }

    public function declineChatJoinRequest(string $chat_id, string $user_id): \stdClass
    {
        $key = "{$this->base_url}/declineChatJoinRequest";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();  
    }

    public function setChatPhoto(string $chat_id, $photo): \stdClass
    {
        $key = "{$this->base_url}/setChatPhoto";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();  
    }

    public function deleteChatPhoto(string $chat_id): \stdClass
    {
        $key = "{$this->base_url}/deleteChatPhoto";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();  
    }

    public function setChatTitle(string $chat_id, string $title): \stdClass
    {
        $key = "{$this->base_url}/setChatTitle";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();  
    }

    public function leaveChat(string $chat_id): \stdClass
    {
        $key = "{$this->base_url}/leaveChat";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();  
    }

    public function getChatAdministrators(string $chat_id): \stdClass
    {
        $key = "{$this->base_url}/getChatAdministrators";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();  
    }

    public function deleteMessage(string $chat_id, string $message_id): \stdClass
    {
        $key = "{$this->base_url}/deleteMessage";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }

    public function sendSticker(string $chat_id, string $sticker): \stdClass
    {
        $key = "{$this->base_url}/sendSticker";

        $response = json_decode((string) Cache::get($key), true);

        return response()->json($response)->getData();
    }
}