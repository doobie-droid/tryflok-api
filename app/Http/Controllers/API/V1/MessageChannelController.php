<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\MessageChannels\Telegram\TelegramService as Telegram;
use App\Jobs\MessageChannels\MessageChannelSubscription as MessageChannelSubscriptionJob;
use App\Jobs\MessageChannels\MessageChannelDeletion as MessageChannelDeletionJob;
use App\Services\Payment\Providers\Flutterwave\Flutterwave;
use App\Services\Payment\Providers\Stripe\Stripe as StripePayment;
use App\Models;
use App\Models\Asset;
use App\Models\User;
use App\Http\Resources\UserResource;
use App\Http\Resources\MessageChannelResource;
use App\Http\Resources\MessageChannelMemberResource;
use App\Models\Configuration;
use App\Services\MessageChannels\Discord\Service as Discord;
use Carbon\Carbon;
use App\Traits\CalculatePercentage;
use App\Constants\Constants;
use App\Rules\AssetType as AssetTypeRule;

class MessageChannelController extends Controller
{
    use calculatePercentage;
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
            Log::info(json_encode($response));
            if (!isset($response->access_token)) {

                return $this->respondBadRequest($response->error);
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

    public function getUserMessageChannels(Request $request, $id)
    {
        try {

            $user = User::with('messageChannelsCreated', 'messageChannelsCreated.prices')
                ->withCount('messageChannelsCreated')
                ->where('id', $id)->orWhere('username', $id)->orWhere('email', $id)->first();

            if (is_null($user)) {
                return $this->respondBadRequest('User not found');
            }

            return $this->respondWithSuccess('User retrieved successfully', [
                'user' => new UserResource($user),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function showMessageChannel(Request $request, $id)
    {
        try {
            $validator = Validator::make(['id' => $id], [
                'id' => ['required', 'string', 'exists:message_channels,id,deleted_at,NULL'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $messageChannel = Models\MessageChannel::where('id', $id)
                ->eagerLoadBaseRelations()
                ->first();

            return $this->respondWithSuccess('Channel retrieved successfully', [
                'messageChannel' => new MessageChannelResource($messageChannel),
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
                'channel_user_id' => ['required_if:provider,telegram', 'string'],
                'provider' => ['required', 'string', 'in:telegram,discord,whatsapp'],
                'type' => ['required', 'string', 'in:group,channel'],
                'price' => ['required'],
                'price.amount' => ['required', 'min:0', 'numeric', 'max:1000'],
                'currency' => ['sometimes', 'nullable', 'string'],
                'description' => ['sometimes', 'nullable', 'string'],
                'cover.asset_id' => ['sometimes', 'string', 'exists:assets,id', new AssetTypeRule('image')],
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

                    Log::info('this is the group name that was provided');
                    Log::info($group_name);
                    $counter = 0;
                    if ($request->type == 'group') {
                        foreach ($resp->result as $results) {

                            Log::info('THIS IS INSIDE THE OUTER GROUP LOOP');
                            Log::info(json_encode($results));
                            if (isset($results->message->chat->title) && strtolower($results->message->chat->title) == $group_name && $results->message->from->id == $request->channel_user_id) {
                                Log::info("These is the group name sourced from telegram in the  $counter iteration of the loop");
                                Log::info($results->message->chat->title);
                                $group_id = $results->message->chat->id;
                                break;
                            }
                            $counter++;
                        }
                    }

                    if ($request->type == 'channel') {

                        foreach ($resp->result as $results) {
                            Log::info('THIS IS INSIDE THE OUTER CHANNEL LOOP');
                            Log::info(json_encode($results));
                            if (isset($results->my_chat_member->chat->title) && strtolower($results->my_chat_member->chat->title) == $group_name && $results->my_chat_member->from->id == $request->channel_user_id) {
                                Log::info("These is the channel name sourced from telegram in the  $counter iteration of the loop");
                                Log::info($results->my_chat_member->chat->title);
                                $group_id = $results->my_chat_member->chat->id;
                                break;
                            }
                            $counter++;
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
            if ($group_id == '') {
                return $this->respondBadRequest('Could not retrieve group or channel ID, make sure you send a message to the group or channel');
            }

            $messageChannel = Models\MessageChannel::create([
                'group_channel_id' => $group_id,
                'group_name' => $request->group_name,
                'user_id' => $user->id,
                'provider' => $request->provider,
                'type' => $request->type,
            ]);

            if (!is_null($request->description)) {
                $messageChannel->description = $request->description;
                $messageChannel->save();
            }

            $messageChannel->prices()->create([
                'amount' => $request->price['amount'],
                'interval' => 'monthly',
                'interval_amount' => 1,
            ]);

            $messageChannel->benefactors()->create([
                'user_id' => $user->id,
                'share' => 100,
            ]);

            if (!is_null($request->cover) && array_key_exists('asset_id', $request->cover) && !is_null($request->cover['asset_id']) && $request->cover['asset_id'] != '') {
                $messageChannel->cover()->attach($request->cover['asset_id'], [
                    'id' => Str::uuid(),
                    'purpose' => 'cover',
                ]);
            }

            $messageChannel = Models\MessageChannel::where('id', $messageChannel->id)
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

    public function updateMessageChannel(Request $request, $id)
    {
        try {
            $validator = Validator::make(array_merge($request->all(), ['id' => $id]), [
                'id' => ['required', 'string', 'exists:message_channels,id,deleted_at,NULL'],
                'group_name' => ['sometimes', 'string'],
                'type' => ['sometimes', 'string', 'in:group,channel'],
                'price' => ['sometimes'],
                'price.amount' => ['sometimes', 'min:0', 'numeric', 'max:1000'],
                'currency' => ['sometimes', 'nullable', 'string'],
                'description' => ['sometimes', 'nullable', 'string'],
                'cover.asset_id' => ['sometimes', 'string', 'exists:assets,id', new AssetTypeRule('image')],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $user = $request->user();

            $messageChannel = Models\MessageChannel::where('id', $id)->where('user_id', $user->id)
                ->eagerLoadBaseRelations()
                ->first();

            if (is_null($messageChannel)) {
                return $this->respondBadRequest('You do not have permission to update this channel');
            }

            if (!is_null($request->cover) && array_key_exists('asset_id', $request->cover) && !is_null($request->cover['asset_id']) && $request->cover['asset_id'] != '') {
                $oldCover = $messageChannel->cover()->first();
                if (!is_null($oldCover)) {
                    $messageChannel->cover()->detach($oldCover->id);
                    $oldCover->delete();
                }

                $messageChannel->cover()->attach($request->cover['asset_id'], [
                    'id' => Str::uuid(),
                    'purpose' => 'cover',
                ]);
            }



            if (!is_null($request->group_name)) {
                $messageChannel->group_name = $request->group_name;
            }

            if (!is_null($request->type)) {
                $messageChannel->type = $request->type;
            }

            if (!is_null($request->currency)) {
                $messageChannel->currency = $request->currency;
            }

            if (!is_null($request->description)) {
                $messageChannel->description = $request->description;
            }



            $messageChannel->save();

            if (!is_null($request->price)) {
                $price = $messageChannel->prices()->first();
                if (is_null($price)) {
                    $messageChannel->prices()->create([
                        'amount' => $request->price['amount'],
                        'interval' => 'one-off',
                        'interval_amount' => 1,
                    ]);
                } else {
                    $price->amount = $request->price['amount'];
                    $price->save();
                }
            }

            $messageChannel = Models\MessageChannel::where('id', $id)->where('user_id', $user->id)
                ->eagerLoadBaseRelations()
                ->first();
            return $this->respondWithSuccess('Channel has been updated successfully', [
                'messageChannel' => new MessageChannelResource($messageChannel),
            ]);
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
                'email' => ['required', 'string', 'email', 'max:255', 'confirmed'],
                'provider' => ['required', 'string', 'in:flutterwave,stripe,wallet'],
                'provider_response' => ['required_if:provider,flutterwave,stripe'],
                'provider_response.transaction_id' => ['required_if:provider,flutterwave'],
                'provider_response.id' => ['required_if:provider,stripe', 'string'],
                'amount_in_cents' => ['required_if:provider,stripe', 'integer'],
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
            $expected_flk_based_on_channel_price = bcmul($total_amount_in_dollars, 1.03, 2) * 100;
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
                    $wallet_balance = (float) $user->wallet->balance;

                    if ($total_amount_in_flk > $wallet_balance) {
                        return $this->respondBadRequest('Your wallet balance is too low to make this purchase. Please fund your wallet with Flok Cowries and try again.');
                    }

                    $newWalletBalance = bcsub($user->wallet->balance, $total_amount_in_flk, 2);
                    $transaction = Models\WalletTransaction::create([
                        'wallet_id' => $user->wallet->id,
                        'amount' => $total_amount_in_flk,
                        'balance' => $newWalletBalance,
                        'transaction_type' => 'deduct',
                        'details' => 'Deduct from wallet to pay for message channel subscription',
                    ]);
                    $user->wallet->balance = $newWalletBalance;
                    $user->wallet->save();
                    $payment_verified = true;
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

            if (!$payment_verified) {
                return $this->respondBadRequest('Payment provider did not verify payment');
            }

            if ($request->provider == 'flutterwave' || $request->provider == 'stripe') {
                $min_variation = $expected_flk_based_on_channel_price - bcmul($expected_flk_based_on_channel_price, .03, 2);
                $max_variation = $expected_flk_based_on_channel_price + bcmul($expected_flk_based_on_channel_price, .03, 2);
                if ($actual_flk_based_on_amount < $min_variation || $actual_flk_based_on_amount > $max_variation) {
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

    public function toggleSubscription(Request $request, $id)
    {
        try {
            $validator = Validator::make(array_merge($request->all(), ['id' => $id]), [
                'email' => ['required', 'string', 'email', 'max:255'],
                'id' => ['required', 'string', 'exists:message_channels,id,deleted_at,NULL'],
                'auto_renew' => ['sometimes', 'required', 'numeric', 'integer', 'min:0', 'max:1'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $messageChannel = Models\MessageChannel::where('id', $request->id)
                ->eagerLoadBaseRelations()
                ->first();

            $subscription = $messageChannel->subscriptions->where('email', $request->email)->first();

            if (is_null($subscription)) {
                return $this->respondBadRequest('You do not have permission to update this subscription');
            }

            if (isset($request->auto_renew) && !is_null($request->auto_renew)) {
                $subscription->auto_renew = $request->auto_renew;
            }

            $subscription->save();

            return $this->respondWithSuccess('Channel subscription was updated successfully', [
                'message_channel' => $messageChannel
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function listSubscribers(Request $request, $message_channel_id)
    {
        try {
            $page = $request->query('page', 1);
            $limit = $request->query('limit', 10);
            $expires_in = $request->query('expires_in', -1);

            $orderBy = $request->query('order_by', 'created_at');
            $orderDirection = $request->query('order_direction', 'desc');


            $keyword = urldecode($request->query('keyword', ''));
            $keywords = explode(' ', $keyword);
            $keywords = array_diff($keywords, ['']);

            $max_items_count = Constants::MAX_ITEMS_LIMIT;

            $validator = Validator::make([
                'page' => $page,
                'limit' => $limit,
                'expires_in' => $expires_in,
                'keyword' => $keyword,
                'order_by' => $orderBy,
                'order_direction' => $orderDirection,
            ], [
                'page' => ['required', 'integer', 'min:1'],
                'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
                'order_by' => ['required', 'string', 'in:created_at,end'],
                'order_direction' => ['required', 'string', 'in:asc,desc'],
                'expires_in' => ['required', 'integer', 'min:-1'],
                'keyword' => ['sometimes', 'string', 'max:200'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }


            $message_channel = Models\MessageChannel::where('id', $request->message_channel_id)->where('user_id', $request->user()->id)->first();

            if (!$message_channel) {
                return $this->respondForbidden('You do not have the permission to view the analytics for that message channel');
            };


            if ($expires_in != -1) {
                $active_subscribers = Models\MessageChannelMemberSubscription::where('status', 'active')
                    ->where('message_channel_id', $request->message_channel_id)
                    ->where('end', '<=', now()->addDays($expires_in))
                    ->pluck('channel_user_id');
            } else {
                $active_subscribers = Models\MessageChannelMemberSubscription::where('status', 'active')
                    ->where('message_channel_id', $request->message_channel_id)
                    ->pluck('channel_user_id');
            }

            $subscribers = Models\MessageChannelMember::where('is_active', 1)
                ->where('message_channel_id', $request->message_channel_id)
                ->whereIn('channel_user_id', $active_subscribers);

            if (!empty($keywords)) {
                $subscribers = $subscribers->where(function ($query) use ($keywords) {
                    $query->where('name', 'LIKE', "%{$keywords[0]}%")
                        ->orWhere('email', 'LIKE', "%{$keywords[0]}%");
                    for ($i = 1; $i < count($keywords); $i++) {
                        $query->orWhere('name', 'LIKE', "%{$keywords[$i]}%")
                            ->orWhere('email', 'LIKE', "%{$keywords[$i]}%");
                    }
                });
            }


            $subscribers = $subscribers
                ->orderBy("{$orderBy}", $orderDirection)
                ->paginate($limit, ['*'], 'page', $page);

            return $this->respondWithSuccess('Subscribers have been listed successfully', [
                'subscribers' =>  MessageChannelMemberResource::collection($subscribers),
                'current_page' => (int) $subscribers->currentPage(),
                'items_per_page' => (int) $subscribers->perPage(),
                'total' => (int) $subscribers->total(),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function deleteMessageChannel(Request $request, $id)
    {

        try {
            $validator = Validator::make(array_merge($request->all(), ['id' => $id]), [
                'delete_reason' => ['sometimes', 'string',],
                'id' => ['required', 'string', 'exists:message_channels,id,deleted_at,NULL'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $message_channels = Models\MessageChannel::all();
            Log::info(json_encode($message_channels));

            $message_channel = Models\MessageChannel::where('id', $request->id)->where('user_id', $request->user()->id)->eagerLoadBaseRelations()->first();

            if (!$message_channel) {
                return $this->respondForbidden('You do not have the permission to delete this channel');
            };

            if (!$request->delete_reason) {
                $request->delete_reason = 'None Provided';
            }


            MessageChannelDeletionJob::dispatch([
                'message_channel' => $message_channel
            ]);

            $message_channel->delete_reason = $request->delete_reason;
            $message_channel->save();
            $message_channel->delete();
            return $this->respondWithSuccess('Channel deleted successfully', [
                'messageChannel' => new MessageChannelResource($message_channel),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
    public function getCreatorAnalytics(Request $request, $message_channel_id)
    {
        try {
            $validator = Validator::make(['id' => $message_channel_id], [
                'id' => ['required', 'string', 'exists:message_channels,id,deleted_at,NULL'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }
            Log::info('Get Creator Analytics started');
            $user = $request->user();
            $messageChannel = Models\MessageChannel::where('user_id', $user->id)
                ->where('id', $message_channel_id)
                ->eagerLoadBaseRelations()
                ->first();

            if (is_null($messageChannel)) {
                return $this->respondBadRequest('You cannot view the analytics of this channel because you do not own it');
            }

            $monthly_revenue = [];
            $prev_monthly_revenue = [];

            //get month over month revenues for creator

            //current month
            $revenues = $messageChannel->revenues
                ->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
                ->sum('amount');
            $monthly_revenue[] = $revenues;

            //previous month
            $prev_revenues = $messageChannel->revenues()
                ->whereBetween('created_at', [Carbon::now()->startOfMonth()->subMonth(), Carbon::now()->endOfMonth()->subMonth()])
                ->sum('amount');
            $prev_monthly_revenue[] = $prev_revenues;

            $monthly_revenue = array_sum($monthly_revenue);
            $prev_monthly_revenue = array_sum($prev_monthly_revenue);
            $revenue_percentage = $this->calculatePercentage($monthly_revenue, $prev_monthly_revenue);

            //get month over month subscriptions for creator
            $monthly_subscriptions = [];
            $prev_monthly_subscriptions = [];

            //current month
            $subscriptions = $messageChannel->subscriptions()
                ->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
                ->count();
            $monthly_subscriptions[] = $subscriptions;

            //previous month
            $prev_subscriptions = $messageChannel->subscriptions()
                ->whereBetween('created_at', [Carbon::now()->startOfMonth()->subMonth(), Carbon::now()->endOfMonth()->subMonth()])
                ->count();
            $prev_monthly_subscriptions[] = $prev_subscriptions;


            $monthly_subscriptions = array_sum($monthly_subscriptions);
            $prev_monthly_subscriptions = array_sum($prev_monthly_subscriptions);
            $subscription_percentage = $this->calculatePercentage($monthly_subscriptions, $prev_monthly_subscriptions);

            return $this->respondWithSuccess('Message Channel Analytics retrieved successfully', [
                'current_month_revenues' => $monthly_revenue,
                'previous_month_revenues' => $prev_monthly_revenue,
                'current_month_subscriptions' => $monthly_subscriptions,
                'previous_month_subscriptions' => $prev_monthly_subscriptions,
                'month_over_month_revenue_growth_decline' => $revenue_percentage,
                'month_over_month_subscription_growth_decline' => $subscription_percentage,
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
}
