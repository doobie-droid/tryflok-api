<?php

use App\Models;
use Tests\MockData;

beforeEach(function() {
    $this->user = Models\User::factory()->create();
    $this->messageChannel = Models\MessageChannel::factory()->create();
    $this->price = $this->messageChannel->prices()->create([
        'amount' => 1,
        'interval' => 'monthly',
        'interval_amount' => 1,
    ]);

    $this->start = now();
    $this->cloneOfStart = clone $this->start;
    $this->end = $this->cloneOfStart->add($this->price->interval_amount, 'month');
});

test('toggle message channel subscription works', function() {
    $subscription = Models\MessageChannelMemberSubscription::factory()->wallet()->create([
        'message_channel_id' => $this->messageChannel->id,
        'email' => $this->user->email,
        'auto_renew' => 0,
        'start' => $this->start,
        'end' => $this->end,
    ]);

    $request = [
        'email' => $this->user->email,
        'auto_renew' => 1,
    ];

    $response = $this->json('PATCH', "/api/v1/message-channels/subscriptions/{$this->messageChannel->id}", $request);
    $response->assertStatus(200);

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $this->messageChannel->id,
        'email' => $this->user->email,
        'auto_renew' => 1,
        'provider' => 'wallet',
    ]);
});

test('toggle message channel subscription works to cancel', function() {
    $subscription = Models\MessageChannelMemberSubscription::factory()->wallet()->create([
        'message_channel_id' => $this->messageChannel->id,
        'email' => $this->user->email,
        'auto_renew' => 1,
        'start' => $this->start,
        'end' => $this->end,
    ]);

    $request = [
        'email' => $this->user->email,
        'auto_renew' => 0,
    ];

    $response = $this->json('PATCH', "/api/v1/message-channels/subscriptions/{$this->messageChannel->id}", $request);
    $response->assertStatus(200);

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $this->messageChannel->id,
        'email' => $this->user->email,
        'auto_renew' => 0,
        'provider' => 'wallet',
    ]);
});