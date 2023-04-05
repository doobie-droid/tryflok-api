<?php

use App\Models;
use Tests\MockData;

beforeEach(function () {
    $this->configuration = Models\Configuration::factory()->naira_to_dollar()->create();
});

test('auto renew user subscription for telegram via flutterwave command works', function () {
    $messageChannel = Models\MessageChannel::factory()->create();
    $channelMember = Models\MessageChannelMember::factory()->create([
        'message_channel_id' => $messageChannel->id,
    ]);
    $price = $messageChannel->prices()->create([
        'amount' => 10,
        'interval' => 'monthly',
        'interval_amount' => 1,
    ]);
    $memberSubscription = Models\MessageChannelMemberSubscription::factory()
        ->flutterwave()
        ->create([
            'message_channel_id' => $messageChannel->id,
            'channel_user_id' => $channelMember->channel_user_id,
            'amount' => 10,
            'start' => now()->subMonth(2),
            'end' => now()->subMonth(),
        ]);

    $transaction_id = date('YmdHis');
    $naira_to_dollar = Models\Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first();
    $channel_price_in_naira = $memberSubscription->amount * $naira_to_dollar->value;
    $amount_spent = $channel_price_in_naira * 1.03;
    $fee_in_naira = bcmul($amount_spent, .015, 2);

    stub_request("https://api.flutterwave.com/v3/tokenized-charges", [
        'status' => 'success',
        'data' => [
            'status' => 'successful',
            'id' => $transaction_id,
            'app_fee' => $fee_in_naira,
            'amount' => $amount_spent,
        ],
    ]);

    $this->artisan('flok:auto-renew-message-channel-subscription')->assertSuccessful();

    $start = now();
    $cloneOfStart = clone $start;
    $end = $cloneOfStart->add($price->interval_amount, 'month');

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $messageChannel->id,
        'channel_user_id' => $channelMember->channel_user_id,
        'status' => 'active',
        'start' => $start,
        'end' => $end,
    ]);
});

test('auto renewal works for stripe', function () {
    $messageChannel = Models\MessageChannel::factory()->create();
    $channelMember = Models\MessageChannelMember::factory()->create([
        'message_channel_id' => $messageChannel->id,
    ]);
    $price = $messageChannel->prices()->create([
        'amount' => 10,
        'interval' => 'monthly',
        'interval_amount' => 1,
    ]);
    $memberSubscription = Models\MessageChannelMemberSubscription::factory()
        ->stripe()
        ->create([
            'message_channel_id' => $messageChannel->id,
            'channel_user_id' => $channelMember->channel_user_id,
            'amount' => 10,
            'start' => now()->subMonth(2),
            'end' => now()->subMonth(),
        ]);

    $transaction_id = date('YmdHis');
    $amount_spent = bcmul($price->amount, 1.03, 2);
    $fee_in_naira = bcmul($amount_spent, .015, 2);

    stub_request("https://api.stripe.com/v1/charges", [
        'status' => 'succeeded',
        'id' => $transaction_id,
        'amount' => $amount_spent,
    ]);

    $this->artisan('flok:auto-renew-message-channel-subscription')->assertSuccessful();

    $start = now();
    $cloneOfStart = clone $start;
    $end = $cloneOfStart->add($price->interval_amount, 'month');

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $messageChannel->id,
        'channel_user_id' => $channelMember->channel_user_id,
        'status' => 'active',
        'start' => $start,
        'end' => $end,
    ]);
});

test('auto renew works for wallet', function () {
    $user = Models\User::factory()->create();
    $user->wallet()->create([
        'balance' => 5000,
    ]);

    $messageChannel = Models\MessageChannel::factory()->create();
    $channelMember = Models\MessageChannelMember::factory()->create([
        'message_channel_id' => $messageChannel->id,
    ]);
    $price = $messageChannel->prices()->create([
        'amount' => 10,
        'interval' => 'monthly',
        'interval_amount' => 1,
    ]);
    $memberSubscription = Models\MessageChannelMemberSubscription::factory()
        ->create([
            'message_channel_id' => $messageChannel->id,
            'channel_user_id' => $channelMember->channel_user_id,
            'flok_user_id' => $user->id,
            'amount' => 10,
            'start' => now()->subMonth(2),
            'end' => now()->subMonth(),
            'provider' => 'wallet',
        ]);

    $this->artisan('flok:auto-renew-message-channel-subscription')->assertSuccessful();

    $start = now();
    $cloneOfStart = clone $start;
    $end = $cloneOfStart->add($price->interval_amount, 'month');

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $messageChannel->id,
        'channel_user_id' => $channelMember->channel_user_id,
        'status' => 'active',
        'start' => $start,
        'end' => $end,
    ]);
});
