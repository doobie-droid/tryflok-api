<?php

use App\Models;
use Tests\MockData;
use Illuminate\Support\Str;
use App\Mail\MessageChannel\InviteLinkMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->configuration = Models\Configuration::factory()->naira_to_dollar()->create();
    $this->bot_token = config('messageChannels.providers.telegram.bot_token');
});

test('user can subscribe to channel', function () {
    Mail::fake();
    $user = Models\User::factory()->create();

    $messageChannel = Models\MessageChannel::factory()->create();
    $price = Models\Price::factory()->create([
        'priceable_id' => $messageChannel->id,
        'priceable_type' => 'message-channel',
        'amount' => 10,
    ]);
    $transaction_id = date('YmdHis');
    $naira_to_dollar = Models\Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first();
    $channel_price_in_naira = $price->amount * $naira_to_dollar->value;
    $amount_spent = $channel_price_in_naira * 1.03;
    $fee_in_naira = bcmul($amount_spent, .015, 2);
    $card_token = 2323232323;

    stub_request("https://api.flutterwave.com/v3/transactions/{$transaction_id}/verify", [
        'status' => 'success',
        'data' => [
            'status' => 'successful',
            'id' => $transaction_id,
            'app_fee' => $fee_in_naira,
            'amount' => $amount_spent,
            'card' => [
                'token' => $card_token,
            ]
        ],
    ]);

    stub_request("https://api.telegram.org/bot{$this->bot_token}/createChatInviteLink", [
        'ok' => 'true',
        'result' => [
            'invite_link' => 'https://t.me/+5HEyzWnTw-lhYTk0'
        ]
    ]);

    $total_amount = bcdiv($amount_spent, $naira_to_dollar->value, 2);
    $request = [
        'name' => $user->name,
        'phone_number' => $user->phone_number,
        'email' => $user->email,
        'email_confirmation' => $user->email,
        'expected_flk_amount' => 100,
        'provider' => 'flutterwave',
        'provider_response' => [
            'transaction_id' => $transaction_id,
        ],
        'channel_user_id' => '98765432',
        'channel_provider' => 'telegram',
        'auto_renew' => 'yes',
        'items' => [
            [
                'id' => $messageChannel->id,
                'price_amount' => 10,
                'price_id' => $price->id,
                'price_interval' => 'monthly',
                'price_interval_amount' => 1,
            ]
        ]
    ];

    $response = $this->json('POST', '/api/v1/message-channels/subscriptions', $request);

    $messageChannelMembers = Models\MessageChannelMember::all();
    Log::info('this is where the contents of that table are:');
    Log::info($messageChannelMembers);
    $this->assertDatabaseHas('message_channel_members', [
        'message_channel_id' => $messageChannel->id,
        'channel_user_id' => $request['channel_user_id'],
        'phone' => $user->phone_number,
        'email' => $user->email,
        'name' => $user->name,
    ]);

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $messageChannel->id,
        'channel_user_id' => $request['channel_user_id'],
        'amount' => $price->amount,
        'card_token' => $card_token,
        'provider' => 'flutterwave',
        'email' => $user->email,
    ]);

    Mail::assertSent(InviteLinkMail::class);
});
