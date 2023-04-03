<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\MessageChannels\Telegram\TelegramService as Telegram;
use App\Jobs\MessageChannels\MessageChannelSubscription as MessageChannelSubscriptionJob;
use App\Models;
use App\Services\Payment\Providers\Flutterwave\Flutterwave;
use App\Services\Payment\Providers\Stripe\Stripe as StripePayment;

class MessageChannelController extends Controller
{   
    public function createMessageChannel(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'group_name' => ['required', 'string'],
                'provider' => ['required', 'string', 'in:telegram,discord,whatsapp'],
                'type' => ['required', 'string', 'in:group,channel'],
                'price' => ['required', 'numeric', 'min:0'],
                'currency' => ['sometimes', 'nullable', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $user = $request->user();
            //retrieve group ID if provider is telegram
            $group_name = strtolower($request->group_name);
            $group_id = '';
            if ($request->provider == 'telegram') {
                $telegram = new Telegram;
                $resp = $telegram->getUpdates();
                if ($resp->ok == true && is_null($resp->result))
                {   
                    return $this->respondBadRequest('Could not retrieve channel ID, make sure you send a message to the channel'); 
                }

                foreach ($resp->result as $results) {
                    if (strtolower($results->message->chat->title) == $group_name) {
                       $group_id = $results->message->chat->id;
                       break;
                    }
                }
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
            }
            return $this->respondWithSuccess('Channel creation was successful');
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
                'provider' => ['required', 'string', 'in:flutterwave,stripe,wallet'],
                'provider_response' => ['required'],
                'provider_response.transaction_id' => ['required_if:provider,flutterwave'],
                'provider_response.id' => ['required_if:provider,stripe', 'string'],
                'amount_in_cents' => ['required_if:provider,stripe', 'integer'],
                'expected_flk_amount' => ['required', 'integer', 'min:1'],
                'currency' => ['sometimes', 'nullable', 'string'],
                'channel_user_id' => ['required_if:channel_provider,telegram', 'string'],
                'channel_provider' => ['required', 'string'],
                'phone_number' => ['required', 'string'],
                'name' => ['required', 'string'],
                'email' => ['required', 'string'],
                'auto_renew' => ['required', 'string', 'in:yes,no'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $messageChannel = Models\MessageChannel::where('id', $request->id)->first(); 
            $messageChannel_price = $messageChannel->price;

            Log::info("message channel subscription began");
            $payment_verified = false;
            $user = '';
            $amount_in_dollars = 0;
            $fee = 0;
            $expected_flk_based_on_amount = 0;
            $provider_id = '';
            $card_token = '';
            $customer_id = '';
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
                        $card_token = $req->data->card->token;
                        $payment_verified = true;
                    }
                    break;
                case 'stripe':
                    $stripe = new StripePayment;
                    $amount_in_dollars = bcdiv($request->amount_in_cents, 100, 2);
                    $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;

                    //create a customer
                    $customer = $stripe->createCustomer($request->provider_response['id'], $request->email );
                    // Charge the Customer instead of the card:
                    $charge = $stripe->createCharge($request->amount_in_cents, 'usd', $customer->id);
                    if ($charge->status === 'succeeded')
                    {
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
                    $amount_in_dollars = (float) $amount_in_dollars;//convert from creator dollars to flk
                    $amount_in_flk = (float) bcmul($amount_in_dollars, 100, 2);
                    $wallet_balance = (float) $user()->wallet->balance;
        
                    if ($amount_in_flk > $wallet_balance) {
                        return $this->respondBadRequest('Your wallet balance is too low to make this purchase. Please fund your wallet with Flok Cowries and try again.');
                    }
        
                    $newWalletBalance = bcsub($user()->wallet->balance, $amount_in_flk, 2);
                    $transaction = Models\WalletTransaction::create([
                        'wallet_id' => $user()->wallet->id,
                        'amount' => $amount_in_flk,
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

            MessageChannelSubscriptionJob::dispatch([
                'channel_provider' => $request->channel->provider,
                'amount' => $amount_in_dollars,
                'flk' => $actual_flk_based_on_amount,
                'fee' => $fee,
                'channel_user_id' => $request->channel_user_id,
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
            ]);      
            
            return $this->respondWithSuccess('Channel subscription was successful');

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
}