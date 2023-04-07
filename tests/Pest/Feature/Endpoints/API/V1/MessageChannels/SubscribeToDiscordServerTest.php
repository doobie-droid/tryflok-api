<?php

use App\Models;
use Tests\MockData;
use Illuminate\Support\Str;
use App\Mail\MessageChannel\InviteLinkMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->configuration = Models\Configuration::factory()->naira_to_dollar()->create();
    Mail::fake();
    $this->user = Models\User::factory()->create();
    $this->amount = 10;
    $this->messageChannel = Models\MessageChannel::factory()->discord()->create();
    $this->price = Models\Price::factory()->create([
        'priceable_id' => $this->messageChannel->id,
        'priceable_type' => 'message-channel',
        'amount' => $this->amount, //10
    ]);

    $this->transaction_id = date('YmdHis');
    $this->naira_to_dollar = Models\Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first();
    $this->channel_price_in_naira = $this->price->amount * $this->naira_to_dollar->value; //7500
    $this->amount_spent = $this->channel_price_in_naira * 1.03; //7700
    $this->fee_in_naira = bcmul($this->amount_spent, .015, 2); //115.5
    $this->card_token = 2323232323;

    stub_request("https://discord.com/api/guilds/{$this->messageChannel->group_channel_id}/channels", MockData\MessageChannel::getDiscordChannels());


    $discord_channel_id = MockData\MessageChannel::getDiscordChannels()[1]["id"];
    stub_request("https://discord.com/api/channels/{$discord_channel_id}/invites", MockData\MessageChannel::createDiscordChannelInvite());
});

afterEach(function () {
    Mail::assertSent(InviteLinkMail::class);
});

test('user can subscribe to Discord channel via Flutterwave', function () {

    stub_request("https://api.flutterwave.com/v3/transactions/{$this->transaction_id}/verify", [
        'status' => 'success',
        'data' => [
            'status' => 'successful',
            'id' => $this->transaction_id,
            'app_fee' => $this->fee_in_naira,
            'amount' => $this->amount_spent,
            'card' => [
                'token' => $this->card_token,
            ]
        ],
    ]);


    $total_amount = bcdiv($this->amount_spent, $this->naira_to_dollar->value, 2);
    $request = [
        'name' => $this->user->name,
        'phone_number' => $this->user->phone_number,
        'email' => $this->user->email,
        'email_confirmation' => $this->user->email,
        // 'expected_flk_amount' => 100,
        'provider' => 'flutterwave',
        'provider_response' => [

            'transaction_id' => $this->transaction_id,
        ],
        'channel_user_id' => "782173275102380033",
        'channel_provider' => 'discord',
        'auto_renew' => 'yes',
        'items' => [
            [
                'id' => $this->messageChannel->id,
                'price_amount' => 10,
                'price_id' => $this->price->id,
                'price_interval' => 'monthly',
                'price_interval_amount' => 1,
            ]
        ]
    ];

    $response = $this->json('POST', '/api/v1/message-channels/subscriptions', $request);
    $response->assertStatus(200);

    $this->assertDatabaseHas('message_channel_members', [
        'message_channel_id' => $this->messageChannel->id,
        'channel_user_id' => $request['channel_user_id'],
        'phone' => $this->user->phone_number,
        'email' => $this->user->email,
        'name' => $this->user->name,
    ]);

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $this->messageChannel->id,
        'channel_user_id' => $request['channel_user_id'],
        'amount' => $this->price->amount,
        'card_token' => $this->card_token,
        'provider' => 'flutterwave',
        'email' => $this->user->email,
    ]);
});

test('subscription works for wallet', function () {
    $this->be($this->user);
    $this->user->wallet()->create([
        'balance' => 5000,
    ]);

    $request = [
        'name' => $this->user->name,
        'phone_number' => $this->user->phone_number,
        'email' => $this->user->email,
        'email_confirmation' => $this->user->email,
        // 'expected_flk_amount' => 100,
        'provider' => 'wallet',
        'channel_user_id' => '98765432',
        'channel_provider' => 'discord',
        'auto_renew' => 'yes',
        'items' => [
            [
                'id' => $this->messageChannel->id,
                'price_amount' => $this->amount,
                'price_id' => $this->price->id,
                'price_interval' => 'monthly',
                'price_interval_amount' => 1,
            ]
        ]
    ];

    $response = $this->json('POST', '/api/v1/message-channels/subscriptions', $request);
    $response->assertStatus(200);

    $this->assertDatabaseHas('message_channel_members', [
        'message_channel_id' => $this->messageChannel->id,
        'channel_user_id' => $request['channel_user_id'],
        'phone' => $this->user->phone_number,
        'email' => $this->user->email,
        'name' => $this->user->name,
    ]);

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $this->messageChannel->id,
        'channel_user_id' => $request['channel_user_id'],
        'amount' => $this->price->amount,
        'flok_user_id' => $this->user->id,
        'provider' => 'wallet',
        'email' => $this->user->email,
    ]);
});

test('user can subscribe to Discord channel via Stripe', function () {
    $id = 'cus_' . date('YmdHis');
    $channel_price_in_cents = $this->price->amount * 100;
    $amount_spent = $channel_price_in_cents * 1.03;
    stub_request("https://api.stripe.com/v1/customers", [
        'id' => $id,
        'email' => $this->user->email,
    ]);

    stub_request("https://api.stripe.com/v1/charges", [
        'id' => $id,
        'status' => 'succeeded',
        'paid' => true,
        'amount' => (int) ($amount_spent),
    ]);

    $request = [
        'name' => $this->user->name,
        'phone_number' => $this->user->phone_number,
        'email' => $this->user->email,
        'email_confirmation' => $this->user->email,
        // 'expected_flk_amount' => 100,
        'provider' => 'stripe',
        'amount_in_cents' => (int) ($amount_spent),
        'provider_response' => [
            'id' => $id,
        ],
        'channel_user_id' => "782173275102380033",
        'channel_provider' => 'discord',
        'auto_renew' => 'yes',
        'items' => [
            [
                'id' => $this->messageChannel->id,
                'price_amount' => 10,
                'price_id' => $this->price->id,
                'price_interval' => 'monthly',
                'price_interval_amount' => 1,
            ]
        ]
    ];

    $response = $this->json('POST', '/api/v1/message-channels/subscriptions', $request);
    $response->assertStatus(200);

    $this->assertDatabaseHas('message_channel_members', [
        'message_channel_id' => $this->messageChannel->id,
        'channel_user_id' => $request['channel_user_id'],
        'phone' => $this->user->phone_number,
        'email' => $this->user->email,
        'name' => $this->user->name,
    ]);

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $this->messageChannel->id,
        'channel_user_id' => $request['channel_user_id'],
        'amount' => $this->price->amount,
        'customer_id' => $id,
        'provider' => 'stripe',
        'email' => $this->user->email,
    ]);
});
