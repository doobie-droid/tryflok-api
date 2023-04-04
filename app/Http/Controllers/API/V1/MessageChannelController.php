<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\MessageChannels\Telegram\TelegramService as Telegram;
use App\Jobs\MessageChannels\MessageChannelSubscription as MessageChannelSubscriptionJob;
use App\Services\Payment\Providers\Flutterwave\Flutterwave;
use App\Services\Payment\Providers\Stripe\Stripe as StripePayment;
use App\Models;
use App\Models\Asset;
use App\Models\Configuration;
use App\Services\MessageChannels\Discord\Service as Discord;



class MessageChannelController extends Controller
{

    public function getUserId(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'code' => ['required', 'string'],
            ]);
            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }
            $discord = new Discord;
            $response = $discord->getAccessToken($request->code);
            if (!$response->access_token) {
                return $this->respondBadRequest('You have entered an invalid code');
            }
            $user_id = $discord->getUserId($response->access_token);
            return $this->respondWithSuccess('User Id has been retrieved  successfully', [
                'user_id' => $user_id,
                'access_token' => $response->access_token
            ]);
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
                    if ($resp->ok == true) {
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


    public function subscribeToChannel(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => ['required', 'string', 'exists:message_channels,id,deleted_at,NULL'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'provider' => ['required', 'string', 'in:flutterwave,stripe'],
                'provider_response' => ['required'],
                'provider_response.transaction_id' => ['required_if:provider,flutterwave'],
                'provider_response.id' => ['required_if:provider,stripe', 'string'],
                'amount_in_cents' => ['required_if:provider,stripe', 'integer'],
                'expected_flk_amount' => ['required', 'integer', 'min:1'],
                'currency' => ['sometimes', 'nullable', 'string'],
                'channel_user_id' => ['required_if:channel_provider,telegram,discord', 'string'],
                'channel_provider' => ['required', 'string', 'in:telegram,discord'],
                'channel_id' => ['required_if:channel_provider,discord', 'string'],
                'access_token' => ['required_if:channel_provider,discord'],
                'phone_number' => ['required', 'string'],
                'name' => ['required', 'string'],
                'email' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $messageChannel = Models\MessageChannel::where('id', $request->id)->first();

            Log::info("message channel subscription began");
            $payment_verified = false;
            $amount_in_dollars = 0;
            $fee = 0;
            $expected_flk_based_on_amount = 0;
            $provider_id = '';
            $naira_to_dollar = Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first();

            switch ($request->provider) {
                case 'flutterwave':
                    $flutterwave = new Flutterwave;
                    $req = $flutterwave->verifyTransaction($request->provider_response['transaction_id']);
                    if (($req->status === 'success' && $req->data->status === 'successful')) {
                        $amount_in_dollars = bcdiv($req->data->amount, $naira_to_dollar->value, 2);
                        $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                        $fee = bcdiv($req->data->app_fee, $naira_to_dollar->value, 2);
                        $provider_id = $req->data->id;
                        $payment_verified = true;
                    }
                    break;
                case 'stripe':
                    $stripe = new StripePayment;
                    $amount_in_dollars = bcdiv($request->amount_in_cents, 100, 2);
                    $expected_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                    $req = $stripe->chargeViaToken($request->amount_in_cents, $request->provider_response['id']);

                    if (($req->status === 'succeeded' && $req->paid === true)) {
                        $fee = bcdiv(bcadd(bcmul(0.029, $req->amount, 2), 30, 2), 100, 2); //2.9% + 30c convert to dollar
                        $amount_in_dollars = bcdiv($req->amount, 100, 2);
                        $expected_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                        $provider_id = $req->id;
                        $payment_verified = true;
                    }
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

            if (!$payment_verified) {
                return $this->respondBadRequest('Payment provider did not verify payment');
            }

            MessageChannelSubscriptionJob::dispatch([
                'channel_provider' => $request->channel_provider,
                'amount' => $amount_in_dollars,
                'flk' => $actual_flk_based_on_amount,
                'fee' => $fee,
                'channel_user_id' => $request->channel_user_id,
                'channel_id' => $request->channel_id,
                'phone_number' => $request->phone_number,
                'email' => $request->email,
                'name' => $request->name,
                'provider' => $request->provider,
                'provider_id' => $provider_id,
                'message_channel' => $messageChannel,
            ]);

            return $this->respondWithSuccess('Channel subscription was successful');
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
}
