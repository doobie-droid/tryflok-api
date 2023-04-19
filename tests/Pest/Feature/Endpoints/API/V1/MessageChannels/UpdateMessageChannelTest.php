<?php

use App\Models;
use Tests\MockData;

test('update message channel works', function () {
    $user = Models\User::factory()->create();
    $this->be($user);
    $messageChannel = Models\MessageChannel::factory()->telegram()->create([
        'user_id' => $user->id,
        'description' => "some description",
    ]);
    $messageChannel->prices()->create([
        'amount' => 1,
        'interval' => 'monthly',
        'interval_amount' => 1,
    ]);

    $request = [
        'group_name' => "some group name",
        'description' => "some group description",
        'price' => [
            'amount' => 2
        ],
    ];
    
    $response = $this->json('PATCH', "/api/v1/message-channels/{$messageChannel->id}", $request);
    $response->assertStatus(200)
    ->assertJsonStructure(MockData\MessageChannel::generateStandardUpdateMessageChannelResponse());

    $this->assertDatabaseHas('message_channels', [
        'id' => $messageChannel->id,
        'group_channel_id' => $messageChannel->group_channel_id,
        'group_name' => $request['group_name'],
        'user_id' => $user->id,
        'provider' => $messageChannel->provider,
        'type' => $messageChannel->type,
        'description' => $request['description'],
    ]);

    $this->assertDatabaseHas('prices', [
        'priceable_id' => $messageChannel->id,
        'amount' => $request['price']['amount'],
    ]);
});