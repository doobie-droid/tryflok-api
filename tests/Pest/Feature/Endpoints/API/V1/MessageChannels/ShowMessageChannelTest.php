<?php

use App\Models;
use Tests\MockData;

test('show message channel works', function () {
    $user = Models\User::factory()->create();
    $messageChannel = Models\MessageChannel::factory()->create();
    $messageChannel->prices()->create([
        'amount' => 1,
        'interval' => 'monthly',
        'interval_amount' => 1,
    ]);
    
    $response = $this->json('GET', "/api/v1/message-channels/{$messageChannel->id}");
    $response->assertStatus(200)
    ->assertJsonStructure(MockData\MessageChannel::generateStandardShowMessageChannelResponse());
});