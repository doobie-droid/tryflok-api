<?php

use App\Models;
use Tests\MockData;
use App\Mail\MessageChannel\ChannelDeleteMail;
use Illuminate\Support\Facades\Mail;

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

test('update cover picture for  message channel works', function () {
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

    $image = Models\Asset::factory()->create();
    $request = [
        'group_name' => "some group name",
        'description' => "some group description",
        'cover' => [
            'asset_id' => $image->id
        ],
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

    $this->assertDatabaseHas('assetables', [
        'asset_id'    =>    $image->id,
        'assetable_id' => $response->getData()->data->messageChannel->id,
        'assetable_type'    =>    Models\MessageChannel::class
    ]);
});

test('delete message channel works', function () {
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
        'delete_reason' => "Delete Reason 1"
    ];

    $response = $this->json('DELETE', "/api/v1/message-channels/{$messageChannel->id}", $request);

    // dd($response->getContent());
    $response->assertStatus(200)
        ->assertJsonStructure(MockData\MessageChannel::generateStandardUpdateMessageChannelResponse());

    $this->assertDatabaseHas('message_channels', [
        'id' => $messageChannel->id,
        'group_channel_id' => $messageChannel->group_channel_id,
        'group_name' => $messageChannel->group_name,
        'user_id' => $user->id,
        'provider' => $messageChannel->provider,
        'type' => $messageChannel->type,
        'delete_reason' => $request['delete_reason'],
    ]);

    $this->assertSoftDeleted($messageChannel);
});

test('channel members are sent emails upon channel delete', function () {
    Mail::fake();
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


    $member = Models\MessageChannelMember::factory(
        [
            'message_channel_id' => $messageChannel->id,
            'channel_user_id' => 1224223234
        ]
    )->create();
    $subscription = Models\MessageChannelMemberSubscription::factory(
        [
            'message_channel_id' => $messageChannel->id,
            'channel_user_id' => $member->channel_user_id,
        ]
    )->wallet()->create();

    $request = [
        'delete_reason' => "Delete Reason 1"
    ];
    $response = $this->json('DELETE', "/api/v1/message-channels/{$messageChannel->id}", $request);

    // dd($response->getContent());
    $response->assertStatus(200)
        ->assertJsonStructure(MockData\MessageChannel::generateStandardUpdateMessageChannelResponse());


    $this->assertSoftDeleted($messageChannel);
    Mail::assertSent(ChannelDeleteMail::class);
});
