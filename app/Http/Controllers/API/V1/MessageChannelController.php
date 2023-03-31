<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\MessageChannels\Telegram\TelegramService as Telegram;

class MessageChannelController extends Controller
{
    public function sendMessage(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'message' => ['required', 'string'],
                'provider' => ['required', 'in:telegram,whatsapp,facebook']
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $telegram = new Telegram;
                    $resp = $telegram->sendMessage($request->chat_id, $request->message);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Message sent successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    // public function addMemberToChannel(Request $request)
    // {
    //     try {
    //         $validator = Validator::make($request->all(), [
    //             'chat_id' => ['required_if:provider,telegram', 'string'],
    //             'user_id' => ['required_if:provider,telegram', 'string'],
    //             'provider' => ['required', 'in:telegram,whatsapp,facebook']
    //         ]);

    //         if ($validator->fails()) {
    //             return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
    //         }

    //         switch ($request->provider) {
    //             case 'telegram':        
    //                 $telegram = new Telegram;
    //                 $resp = $telegram->addChatMember($request->chat_id, $request->user_id);
    //                 if ($resp->ok == true)
    //                     {
    //                         return $this->respondWithSuccess('Member added successfully');        
    //                     }
    //                 break;
    //             case 'whatsapp':
                    
    //                 break;
    //             case 'facebook':
                    
    //                 break;
    //             default:
    //                 return $this->respondBadRequest('Invalid provider specified');
    //         }

    //     } catch (\Exception $exception) {
    //         Log::error($exception);
    //         return $this->respondInternalError('Oops, an error occurred. Please try again later.');
    //     }
    // }

    public function removeMemberFromChannel(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'user_id' => ['required_if:provider,telegram', 'string'],
                'provider' => ['required', 'in:telegram,whatsapp,facebook']
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $telegram = new Telegram;
                    $resp = $telegram->kickChatMember($request->chat_id, $request->user_id);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Member removed successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function forwardMessage(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'message_id' => ['required_if:provider,telegram', 'string'],
                'from_chat_id' => ['required_if:provider,telegram', 'string'],
                'provider' => ['required', 'in:telegram,whatsapp,facebook']
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $telegram = new Telegram;
                    $resp = $telegram->forwardMessage($request->chat_id, $request->user_id);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Message Forwarded successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function deleteMessage(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'message_id' => ['required_if:provider,telegram', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $telegram = new Telegram;
                    $resp = $telegram->deleteMessage($request->chat_id, $request->user_id);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Message deleted successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function sendPhoto(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'asset_id' => ['required', 'string'],
                'provider' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $asset = Asset::where('id', $request->asset_id)->first();
                    $telegram = new Telegram;
                    $resp = $telegram->sendPhoto($request->chat_id, $asset->url);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Photo sent successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function sendDocument(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'asset_id' => ['required', 'string'],
                'provider' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $asset = Asset::where('id', $request->asset_id)->first();
                    $telegram = new Telegram;
                    $resp = $telegram->sendDocument($request->chat_id, $asset->url);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Document sent successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
    
    public function sendVideo(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'asset_id' => ['required', 'string'],
                'provider' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $asset = Asset::where('id', $request->asset_id)->first();
                    $telegram = new Telegram;
                    $resp = $telegram->sendVideo($request->chat_id, $asset->url);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Video sent successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function leaveChat(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'provider' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $telegram = new Telegram;
                    $resp = $telegram->leaveChat($request->chat_id);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Left chat successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }    

    public function promoteChatMember(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'user_id' => ['required_if:provider,telegram', 'string'],
                'provider' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $telegram = new Telegram;
                    $resp = $telegram->promoteChatMember($request->chat_id, $request->user_id);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Member promoted successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }  

    public function sendContact(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'phone_number' => ['required_if:provider,telegram', 'string'],
                'first_name' => ['required_if:provider,telegram', 'string'],
                'provider' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $telegram = new Telegram;
                    $resp = $telegram->sendContact($request->chat_id, $request->phone_number, $request->first_name);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Contact sent successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
    
    public function createChatInviteLink(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'provider' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $telegram = new Telegram;
                    $resp = $telegram->createChatInviteLink($request->chat_id);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Chat link created successfully', [
                                'invite_link' => $resp->result->invite_link,
                            ]);        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function banChatMember(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'user_id' => ['required_if:provider,telegram', 'string'],
                'provider' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $telegram = new Telegram;
                    $resp = $telegram->banChatMember($request->chat_id, $request->user_id);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Member banned successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function unbanChatMember(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat_id' => ['required_if:provider,telegram', 'string'],
                'user_id' => ['required_if:provider,telegram', 'string'],
                'provider' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'telegram':        
                    $telegram = new Telegram;
                    $resp = $telegram->unbanChatMember($request->chat_id, $request->user_id);
                    if ($resp->ok == true)
                        {
                            return $this->respondWithSuccess('Member unbanned successfully');        
                        }
                    break;
                case 'whatsapp':
                    
                    break;
                case 'facebook':
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
}
