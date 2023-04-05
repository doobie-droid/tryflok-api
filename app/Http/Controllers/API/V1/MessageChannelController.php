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

            if (!isset($response->access_token)) {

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


    public function createMessageChannel(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'group_name' => ['required', 'string'],
                'group_id' => ['required_if:provider,discord', 'string'],
                'provider' => ['required', 'string', 'in:telegram,discord,whatsapp'],
                'type' => ['required', 'string', 'in:group,channel'],
                'price' => ['required'],
                'price.amount' => ['required', 'min:0', 'numeric', 'max:1000'],
                'currency' => ['sometimes', 'nullable', 'string'],
            ]);
            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }
            $user = $request->user();
            //retrieve group ID if provider is telegram
            $group_name = strtolower($request->group_name);
            $group_id = '';
            switch ($request->provider) {
                case 'telegram':
                    $telegram = new Telegram;
                    $resp = $telegram->getUpdates();
                    if ($resp->ok == true && is_null($resp->result)) {
                        return $this->respondBadRequest('Could not retrieve channel ID, make sure you send a message to the channel');
                    }

                    if ($request->type == 'group') {
                        foreach ($resp->result as $results) {
                            if (isset($results->message) && strtolower($results->message->chat->title) == $group_name) {
                                $group_id = $results->message->chat->id;
                                break;
                            }
                        }
                    }

                    if ($request->type == 'channel') {
                        foreach ($resp->result as $results) {
                            if (isset($results->channel_post) && strtolower($results->channel_post->chat->title) == $group_name) {
                                $group_id = $results->channel_post->chat->id;
                                break;
                            }
                        }
                    }
                    break;
                case 'discord':
                    $discord = new Discord;
                    $response = $discord->getGroup($request->group_id);

                    if (!isset($response->id)) {

                        return $this->respondBadRequest('Your id is invalid and the server does not exist');
                    }

                    $group_id = $response->id;
                    $request->group_name = $response->name;
                    break;
                case 'whatsapp':
                    echo "i equals 2";
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

            if (is_null($group_id)) {
                return $this->respondBadRequest('Could not retrieve group or channel ID, make sure you send a message to the group or channel');
            }

            $messageChannel = Models\MessageChannel::where('group_channel_id', $group_id)->first();

            if (is_null($messageChannel)) {
                $messageChannel = Models\MessageChannel::create([
                    'group_channel_id' => $group_id,
                    'group_name' => $request->group_name,
                    'user_id' => $user->id,
                    'provider' => $request->provider,
                    'price' => $request->price,
                    'currency' => $request->currency,
                    'type' => $request->type,
                ]);

                $messageChannel->prices()->create([
                    'amount' => $request->price['amount'],
                    'interval' => 'monthly',
                    'interval_amount' => 1,
                ]);

                $messageChannel->benefactors()->create([
                    'user_id' => $user->id,
                    'share' => 100,
                ]);
            }
            $messageChannel = $messageChannel
                ->eagerLoadBaseRelations()
                ->first();

            return $this->respondWithSuccess('Channel creation was successful', [
                'message_channel' => $messageChannel,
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
                'name' => ['required', 'string'],
                'phone_number' => ['required', 'string'],
                'email' => ['required', 'string', 'email', 'max:255', 'confirm'],
                'provider' => ['required', 'string', 'in:flutterwave,stripe,wallet'],
                'provider_response' => ['required'],
                'provider_response.transaction_id' => ['required_if:provider,flutterwave'],
                'provider_response.id' => ['required_if:provider,stripe', 'string'],
                'amount_in_cents' => ['required_if:provider,stripe', 'integer'],
                'expected_flk_amount' => ['required', 'integer', 'min:1'],
                'channel_user_id' => ['required_if:channel_provider,telegram,discord', 'string'],
                'channel_provider' => ['required', 'string', 'in:telegram,discord'],
                'auto_renew' => ['required', 'string', 'in:yes,no'],
                'items' => ['required'],
                'items.*.id' => ['required', 'string', 'exists:message_channels,id,deleted_at,NULL'],
                'items.*.price_amount' => ['required', 'numeric', 'min:0'],
                'items.*.price_id' => ['required', 'string', 'exists:prices,id'],
                'items.*.price_interval' => ['required', 'string', 'in:monthly,one-off'],
                'items.*.price_interval_amount' => ['required', 'min:1', 'max:1', 'numeric', 'integer'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }
            $total_amount_in_dollars = 0;
            foreach ($request->items as $item) {
                $price = Models\Price::where('id', $item['price_id'])->first();
                if (is_null($price)) {
                    continue;
                }
                $actual_price = $price->amount;
                $total_amount_in_dollars = bcadd($total_amount_in_dollars, $actual_price, 2);
                $messageChannel = Models\MessageChannel::where('id', $item['id'])->first();
            }

            Log::info("message channel subscription began");
            $payment_verified = false;
            $user = '';
            $amount_in_dollars = 0;
            $fee = 0;
            $actual_flk_based_on_amount = 0;
            $expected_flk_based_on_channel_price = bcdiv($total_amount_in_dollars, 1.03, 2) * 100;
            $provider_id = '';
            $card_token = '';
            $customer_id = '';
            $naira_to_dollar = Models\Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first();

            switch ($request->provider) {
                case 'flutterwave':
                    $flutterwave = new Flutterwave;
                    $req = $flutterwave->verifyTransaction($request->provider_response['transaction_id']);
                    if (($req->status === 'success' && $req->data->status === 'successful')) {
                        $amount_in_dollars = bcdiv($req->data->amount, $naira_to_dollar->value, 2);
                        $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                        $fee = bcdiv($req->data->app_fee, $naira_to_dollar->value, 2);
                        $provider_id = $req->data->id;
                        $card_token = $req->data->card->token;
                        $payment_verified = true;
                    }
                    break;
                case 'stripe':
                    $stripe = new StripePayment;
                    $amount_in_dollars = bcdiv($request->amount_in_cents, 100, 2);
                    $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;

                    //create a customer
                    $customer = $stripe->createCustomer($request->provider_response['id'], $request->email);
                    // Charge the Customer instead of the card:
                    $charge = $stripe->createCharge($request->amount_in_cents, 'usd', $customer->id);
                    if ($charge->status === 'succeeded') {
                        $customer_id = $customer->id;
                        $fee = bcdiv(bcadd(bcmul(0.029, $charge->amount, 2), 30, 2), 100, 2); //2.9% + 30c convert to dollar
                        $amount_in_dollars = bcdiv($charge->amount, 100, 2);
                        $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                        $provider_id = $charge->id;
                        $payment_verified = true;
                    }
                    break;
                case 'wallet':
                    $user = $request->user();
                    if (is_null($user)) {
                        return $this->respondBadRequest('Log in to use wallet');
                    }
                    $total_amount_in_dollars = (float) $total_amount_in_dollars; //convert from creator dollars to flk
                    $total_amount_in_flk = (float) bcmul($total_amount_in_dollars, 100, 2);
                    $wallet_balance = (float) $user()->wallet->balance;

                    if ($total_amount_in_flk > $wallet_balance) {
                        return $this->respondBadRequest('Your wallet balance is too low to make this purchase. Please fund your wallet with Flok Cowries and try again.');
                    }

                    $newWalletBalance = bcsub($user()->wallet->balance, $total_amount_in_flk, 2);
                    $transaction = Models\WalletTransaction::create([
                        'wallet_id' => $user()->wallet->id,
                        'amount' => $total_amount_in_flk,
                        'balance' => $newWalletBalance,
                        'transaction_type' => 'deduct',
                        'details' => 'Deduct from wallet to pay for message channel subscription',
                    ]);
                    $user()->wallet->balance = $newWalletBalance;
                    $user()->wallet->save();
                    $payment_verified = true;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

            if (!$payment_verified) {
                return $this->respondBadRequest('Payment provider did not verify payment');
            }

            if ($request->provider == 'flutterwave' || $request->provider == 'stripe') {
                $min_variation = $expected_flk_based_on_channel_price - bcmul($expected_flk_based_on_channel_price, .03, 2);
                $max_variation = $expected_flk_based_on_channel_price + bcmul($expected_flk_based_on_channel_price, .03, 2);
                if ($actual_flk_based_on_amount < $min_variation || $request->expected_flk_amount > $max_variation) {
                    return $this->respondBadRequest("Flok Cowrie conversion is not correct. Expects +/-3% of {$expected_flk_based_on_channel_price} based on channel price [{$total_amount_in_dollars}] but got {$actual_flk_based_on_amount} from amount paid [{$amount_in_dollars}]");
                }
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
                'card_token' => $card_token,
                'customer_id' => $customer_id,
                'auto_renew' => $request->auto_renew,
                'flok_user' => $user,
                'items' => $request->items,
            ]);

            return $this->respondWithSuccess('Channel subscription was successful');
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
}
