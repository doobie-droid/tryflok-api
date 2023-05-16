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
use App\DTOs\MessageChannels\Requests\GetUserIdDTO;
use App\DTOs\MessageChannels\Requests\ListSubscribersDTO;
use App\DTOs\MessageChannels\Requests\CreateMessageChannelDTO;
use App\DTOs\MessageChannels\Requests\ToggleSubscriptionToMessageChannelDTO;
use App\DTOs\MessageChannels\Requests\UpdateMessageChannelDTO;
use App\DTOs\MessageChannels\Requests\SubscribeToMessageChannelDTO;
use App\Interactors\MessageChannels\CreateMessageChannelInteractor;
use App\Interactors\MessageChannels\UpdateMessageChannelInteractor;
use App\Interactors\MessageChannels\DeleteMessageChannelInteractor;
use App\Queries\MessageChannels\SubscribersQuery;
use App\DTOs\MessageChannels\Requests\DeleteMessageChannelDTO;

class MessageChannelController extends Controller
{
    use calculatePercentage;

    /**
     * @OA\Post(
     *      path="message-channels/discord/user",
     *      operationId="getUserId",
     *      tags={"MessageChannels"},
     *      summary="gets a discord user Id",
     *      description="gets a discord user Id",
     *      @OA\Parameter(
     *          name="CODE",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="string"
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="User Id has been retrieved  successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="message-channel",
     *                           ref="#/components/schemas/MessageChannel"
     *                         ),
     *                      @OA\Property(
     *                           property="code",
     *                           type="string",
     *                           description="discord access code"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    public function getUserId(Request $request)
    {
        $getUserIdDto = new GetUserIdDTO($request->all());
        $discord = new Discord;
        $response = $discord->getAccessToken($getUserIdDto->code);
        Log::info(json_encode($response));

        if (!isset($response->access_token)) {
            return $this->respondBadRequest($response->error);
        }
        $user_id = $discord->getUserId($response->access_token);

        return $this->respondWithSuccess('User Id has been retrieved  successfully', [
            'user_id' => $user_id,
            'access_token' => $response->access_token
        ]);
    }

    /**
     * @OA\Get(
     *      path="message-channels/",
     *      operationId="getMessageChannels",
     *      tags={"MessageChannels"},
     *      summary="gets all message channels",
     *      description="gets all message channels",
     *      @OA\Response(
     *          response=200,
     *          description="Channels retrieved successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="message-channel",
     *                           ref="#/components/schemas/MessageChannel"
     *                         ),
     *                      @OA\Property(
     *                           property="code",
     *                           type="string",
     *                           description="discord access code"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function getUserMessageChannels(Request $request, $id)
    {
        $user = User::with('messageChannelsCreated', 'messageChannelsCreated.prices')
            ->withCount('messageChannelsCreated')
            ->where('id', $id)->orWhere('username', $id)->orWhere('email', $id)->first();

        if (is_null($user)) {
            return $this->respondBadRequest('User not found');
        }

        return $this->respondWithSuccess('Channels retrieved successfully', [
            'user' => new UserResource($user),
        ]);
    }

    /**
     * @OA\Get(
     *      path="message-channels/{id}",
     *      operationId="showMessageChannel",
     *      tags={"MessageChannels"},
     *      summary="gets a single message channel",
     *      description="gets a single message channel",
     *      @OA\Response(
     *          response=200,
     *          description="Channel retrieved successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="message-channel",
     *                           ref="#/components/schemas/MessageChannel"
     *                         ),
     *                      @OA\Property(
     *                           property="code",
     *                           type="string",
     *                           description="discord access code"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function showMessageChannel(Request $request, $id)
    {
        $messageChannel = Models\MessageChannel::where('id', $id)->eagerLoadBaseRelations()->first();
        if (is_null($messageChannel)) {
            return $this->respondBadRequest("Channel not found");
        }

        return $this->respondWithSuccess('Channel retrieved successfully', [
            'messageChannel' => new MessageChannelResource($messageChannel),
        ]);
    }

    /**
     * @OA\Post(
     *      path="/message-channels",
     *      operationId="createMessageChannel",
     *      tags={"MessageChannel"},
     *      summary="Create a MessageChannel",
     *      description="Creates a MessageChannel",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/CreateMessageChannelRequest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Channel creation was successful",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="messageChannel",
     *                           ref="#/components/schemas/MessageChannel"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function createMessageChannel(Request $request)
    {
        $createChannelDTO = new CreateMessageChannelDTO($request->all());
        $user = $request->user();
        //retrieve group ID if provider is telegram
        $group_name = strtolower($createChannelDTO->group_name);
        $group_id = '';
        switch ($createChannelDTO->provider) {
            case 'telegram':
                $telegram = new Telegram;
                $resp = $telegram->getUpdates();
                if ($resp->ok == true && is_null($resp->result)) {
                    return $this->respondBadRequest('Could not retrieve channel ID, make sure you send a message to the channel');
                }

                Log::info('this is the group name that was provided');
                Log::info($group_name);
                $counter = 0;
                if ($createChannelDTO->type == 'group') {
                    foreach ($resp->result as $results) {

                        Log::info('THIS IS INSIDE THE OUTER GROUP LOOP');
                        Log::info(json_encode($results));
                        if (isset($results->message->chat->title) && strtolower($results->message->chat->title) == $group_name && $results->message->from->id == $createChannelDTO->channel_user_id) {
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
                        if (isset($results->my_chat_member->chat->title) && strtolower($results->my_chat_member->chat->title) == $group_name && $results->my_chat_member->from->id == $createChannelDTO->channel_user_id) {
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
                $response = $discord->getGroup($createChannelDTO->group_id);

                if (!isset($response->id)) {
                    return $this->respondBadRequest('Your id is invalid and the server does not exist');
                }

                $group_id = $response->id;
                $createChannelDTO->group_name = $response->name;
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

        $createChannelDTO = new CreateMessageChannelDTO(array_merge($request->all(), ['group_id' => $group_id]));
        $messageChannel = CreateMessageChannelInteractor::execute($createChannelDTO);

        $messageChannel = Models\MessageChannel::where('id', $messageChannel->id)->eagerLoadBaseRelations()->first();

        return $this->respondWithSuccess('Channel creation was successful', [
            'message_channel' => $messageChannel,
        ]);
    }

    /**
     * @OA\Patch(
     *      path="/message-channels/{id}",
     *      operationId="updateMessageChannel",
     *      tags={"MessageChannel"},
     *      summary="Update a MessageChannel",
     *      description="Updates a MessageChannel",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/UpdateMessageChannelRequest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Channel has been updated successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="messageChannel",
     *                           ref="#/components/schemas/MessageChannel"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function updateMessageChannel(Request $request, $id)
    {
        $user = $request->user();
        $messageChannel = Models\MessageChannel::where('id', $id)->first();
       
        if(is_null($messageChannel)) {
            return $this->respondBadRequest('Channel not found');
        }

        if ($messageChannel->user_id != $user->id) {
            return $this->respondBadRequest('You do not have permission to update this channel');
        }

        $updateDTO = new UpdateMessageChannelDTO(array_merge($request->all(), ['messageChannel' => $messageChannel]));
        $messageChannel = UpdateMessageChannelInteractor::execute($updateDTO);
            
        $messageChannel = Models\MessageChannel::where('id', $messageChannel->id)->eagerLoadBaseRelations()->first();

        return $this->respondWithSuccess('Channel has been updated successfully', [
            'messageChannel' => new MessageChannelResource($messageChannel),
        ]);
    }

    /**
     * @OA\Post(
     *      path="/message-channels/subscriptions",
     *      operationId="subscribeToMessageChannel",
     *      tags={"MessageChannel"},
     *      summary="Subscribe to a MessageChannel",
     *      description="subscribes to a MessageChannel",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/SubscribeToMessageChannelRequest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Channel subscription was successful",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="messageChannel",
     *                           ref="#/components/schemas/MessageChannel"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function subscribeToChannel(Request $request)
    {
        $subscribeDTO = new SubscribeToMessageChannelDTO($request->all());
        $total_amount_in_dollars = 0;
        foreach ($subscribeDTO->items as $item) {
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

        switch ($subscribeDTO->provider) {
            case 'flutterwave':
                $flutterwave = new Flutterwave;
                $req = $flutterwave->verifyTransaction($subscribeDTO->provider_response['transaction_id']);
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
                $amount_in_dollars = bcdiv($subscribeDTO->amount_in_cents, 100, 2);
                $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;

                //create a customer
                $customer = $stripe->createCustomer($subscribeDTO->provider_response['id'], $subscribeDTO->email);
                // Charge the Customer instead of the card:
                $charge = $stripe->createCharge($subscribeDTO->amount_in_cents, 'usd', $customer->id);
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

        if ($subscribeDTO->provider == 'flutterwave' || $subscribeDTO->provider == 'stripe') {
            $min_variation = $expected_flk_based_on_channel_price - bcmul($expected_flk_based_on_channel_price, .03, 2);
            $max_variation = $expected_flk_based_on_channel_price + bcmul($expected_flk_based_on_channel_price, .03, 2);
            if ($actual_flk_based_on_amount < $min_variation || $actual_flk_based_on_amount > $max_variation) {
                return $this->respondBadRequest("Flok Cowrie conversion is not correct. Expects +/-3% of {$expected_flk_based_on_channel_price} based on channel price [{$total_amount_in_dollars}] but got {$actual_flk_based_on_amount} from amount paid [{$amount_in_dollars}]");
            }
        }

        MessageChannelSubscriptionJob::dispatch([
            'channel_provider' => $subscribeDTO->channel_provider,
            'amount' => $amount_in_dollars,
            'flk' => $actual_flk_based_on_amount,
            'fee' => $fee,
            'channel_user_id' => $subscribeDTO->channel_user_id,
            // 'channel_id' => $subscribeDTO->channel_id,
            'phone_number' => $subscribeDTO->phone_number,
            'email' => $subscribeDTO->email,
            'name' => $subscribeDTO->name,
            'provider' => $subscribeDTO->provider,
            'provider_id' => $provider_id,
            'message_channel' => $messageChannel,
            'card_token' => $card_token,
            'customer_id' => $customer_id,
            'auto_renew' => $subscribeDTO->auto_renew,
            'flok_user' => $user,
            'items' => $subscribeDTO->items,
        ]);

        return $this->respondWithSuccess('Channel subscription was successful');
    }

    /**
     * @OA\Patch(
     *      path="/message-channels/subscriptions/{id}",
     *      operationId="toggleSubscription",
     *      tags={"MessageChannel"},
     *      summary="toggle subscription to a MessageChannel",
     *      description="toggles subscription to a MessageChannel",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/ToggleSubscriptionToMessageChannelRequest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Channel subscription was updated successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="messageChannel",
     *                           ref="#/components/schemas/MessageChannel"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function toggleSubscription(Request $request, $id)
    {
        $messageChannel = Models\MessageChannel::where('id', $id) ->eagerLoadBaseRelations()->first();
       
        if(is_null($messageChannel)) {
            return $this->respondBadRequest('Channel not found');
        }

        $toggleSubscriptionDTO = new ToggleSubscriptionToMessageChannelDTO($request->all());
        $subscription = $messageChannel->subscriptions->where('email', $toggleSubscriptionDTO->email)->first();

        if (is_null($subscription)) {
            return $this->respondBadRequest('You do not have permission to update this subscription');
        }

        if (isset($toggleSubscriptionDTO->auto_renew) && !is_null($toggleSubscriptionDTO->auto_renew)) {
            $subscription->auto_renew = $toggleSubscriptionDTO->auto_renew;
        }

        $subscription->save();

        return $this->respondWithSuccess('Channel subscription was updated successfully', [
            'message_channel' => $messageChannel
        ]);
    }

    /**
     * @OA\Get(
     *      path="/message-channels/subscribers/{message_channel_id}",
     *      operationId="listSubscribers",
     *      tags={"MessageChannel"},
     *      summary="list subscribers to a MessageChannel",
     *      description="lists subscribers to a MessageChannel",
     *      @OA\Response(
     *          response=200,
     *          description="Subscribers have been retrieved successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="messageChannel",
     *                           ref="#/components/schemas/MessageChannel"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    public function listSubscribers(Request $request, $message_channel_id)
    {
        $messageChannel = Models\MessageChannel::where('id', $message_channel_id) ->eagerLoadBaseRelations()->first();
       
        if(is_null($messageChannel)) {
            return $this->respondBadRequest('Channel not found');
        }

        if ($messageChannel->user_id != $request->user()->id) {
            return $this->respondForbidden('You do not have the permission to view the analytics for that message channel');
        };

        $page = $request->query('page', 1);
        $limit = $request->query('limit', 10);
        $expires_in = $request->query('expires_in', -1);

        $orderBy = $request->query('order_by', 'created_at');
        $orderDirection = $request->query('order_direction', 'desc');

        $keyword = urldecode($request->query('keyword', ''));

        $listContentDTO = new ListSubscribersDTO([
            'page' => $page,
            'limit' => $limit,
            'keyword' => $keyword,
            'order_by' => $orderBy,
            'order_direction' => $orderDirection,
            'expires_in' => $expires_in,
            'messageChannel' => $messageChannel,
        ]);
        
        $subscribers = SubscribersQuery::execute($listContentDTO);

        $subscribers = $subscribers
            ->orderBy("{$listContentDTO->order_by}", $listContentDTO->order_direction)
            ->paginate($listContentDTO->limit, ['*'], 'page', $listContentDTO->page);

        return $this->respondWithSuccess('Subscribers have been retrieved successfully', [
            'subscribers' =>  MessageChannelMemberResource::collection($subscribers),
            'current_page' => (int) $subscribers->currentPage(),
            'items_per_page' => (int) $subscribers->perPage(),
            'total' => (int) $subscribers->total(),
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/message-channels/{id}",
     *      operationId="DeleteMessageChannel",
     *      tags={"MessageChannel"},
     *      summary="Delete a MessageChannel",
     *      description="deletes a MessageChannel",
     *      @OA\Response(
     *          response=200,
     *          description="Channel deleted successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="messageChannel",
     *                           ref="#/components/schemas/MessageChannel"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */ 

    public function deleteMessageChannel(Request $request, $id)
    {
        $user = $request->user();
        $messageChannel = Models\MessageChannel::where('id', $id)->first();
       
        if(is_null($messageChannel)) {
            return $this->respondBadRequest('Channel not found');
        }

        if ($messageChannel->user_id != $user->id) {
            return $this->respondBadRequest('You do not have permission to delete this channel');
        }

        $deleteDTO = new DeleteMessageChannelDTO(array_merge($request->all(), ['messageChannel' => $messageChannel]));

        $message_channel = DeleteMessageChannelInteractor::execute($deleteDTO);
        
        return $this->respondWithSuccess('Channel deleted successfully', [
            'messageChannel' => new MessageChannelResource($message_channel),
        ]);
    }

    /**
     * @OA\Get(
     *      path="/message-channels/analytics/{message_channel_id}",
     *      operationId="GetMessageChannelAnalytics",
     *      tags={"MessageChannel"},
     *      summary="Get Message Channel Analytics",
     *      description="Gets Message Channel Analytics",
     *      @OA\Response(
     *          response=200,
     *          description="Message Channel Analytics retrieved successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="messageChannel",
     *                           ref="#/components/schemas/MessageChannel"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function getCreatorAnalytics(Request $request, $message_channel_id)
    {
        $user = $request->user();
        $messageChannel = Models\MessageChannel::where('id', $message_channel_id)->eagerLoadBaseRelations()->first();
       
        if(is_null($messageChannel)) {
            return $this->respondBadRequest('Channel not found');
        }

        if ($messageChannel->user_id != $user->id) {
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
        $prev_revenues = $messageChannel->revenues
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
        $subscriptions = $messageChannel->subscriptions
            ->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->count();
        $monthly_subscriptions[] = $subscriptions;

        //previous month
        $prev_subscriptions = $messageChannel->subscriptions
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
    }
}
