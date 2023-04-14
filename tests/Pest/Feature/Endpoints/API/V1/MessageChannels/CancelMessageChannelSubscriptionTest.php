<?php

use App\Models;
use Tests\MockData;

test('cancel message channel subscription works', function() {
    $user = Models\User::factory()->create();
    $messageChannel = Models\MessageChannel::factory()->create();
    $price = $messageChannel->prices()->create([
        'amount' => 1,
        'interval' => 'monthly',
        'interval_amount' => 1,
    ]);

    $start = now();
    $cloneOfStart = clone $start;
    $end = $cloneOfStart->add($price->interval_amount, 'month');

    $subscription = Models\MessageChannelMemberSubscription::factory()->wallet()->create([
        'message_channel_id' => $messageChannel->id,
        'email' => $user->email,
        'start' => $start,
        'end' => $end,
    ]);

    $request = [
        'email' => $user->email,
    ];

    $response = $this->json('PATCH', "/api/v1/message-channels/subscriptions/{$messageChannel->id}", $request);
    $response->assertStatus(200);

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $messageChannel->id,
        'email' => $user->email,
        'status' => 'inactive',
        'auto_renew' => 0,
        'provider' => 'wallet',
    ]);
});