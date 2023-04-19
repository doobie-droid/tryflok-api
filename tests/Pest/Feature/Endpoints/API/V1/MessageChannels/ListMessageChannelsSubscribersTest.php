<?php

use App\Constants;
use App\Models;
use Tests\MockData;

beforeEach(function () {
    $this->configuration = Models\Configuration::factory()->naira_to_dollar()->create();
    $this->user = Models\User::factory()->create();
    $this->amount = 2;
    $this->messageChannel = Models\MessageChannel::factory([
        'user_id' => $this->user->id
    ])->create();
    $this->price = Models\Price::factory()->create([
        'priceable_id' => $this->messageChannel->id,
        'priceable_type' => 'message-channel',
        'amount' => $this->amount, //10
    ]);
    $this->member1 = Models\MessageChannelMember::factory(
        [
            'message_channel_id' => $this->messageChannel->id,
            'channel_user_id' => 12243234,
            'name' => 'Douglas Leslie'
        ]
    )->create();
    $this->member2 = Models\MessageChannelMember::factory(
        [
            'message_channel_id' => $this->messageChannel->id,
            'channel_user_id' => 1224321234,
            'email' => 'leslie@hotmail.com'
        ]
    )->create();
    $this->member3 = Models\MessageChannelMember::factory(
        [
            'message_channel_id' => $this->messageChannel->id,
            'channel_user_id' => 1224223234
        ]
    )->create();
    $this->subscription1 = Models\MessageChannelMemberSubscription::factory(
        [
            'message_channel_id' => $this->messageChannel->id,
            'channel_user_id' => $this->member1->channel_user_id,
        ]
    )->wallet()->create();
    $this->subscription2 = Models\MessageChannelMemberSubscription::factory(
        [
            'message_channel_id' => $this->messageChannel->id,
            'channel_user_id' => $this->member2->channel_user_id,
        ]
    )->flutterwave()->create();
    $this->subscription3 = Models\MessageChannelMemberSubscription::factory(
        [
            'message_channel_id' => $this->messageChannel->id,
            'channel_user_id' => $this->member3->channel_user_id,
        ]
    )->stripe()->create();
});


test('retrieve subscriber content fails with invalid parameters', function () {
    $this->be($this->user);
    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?expires_in=-2");
    $response->assertStatus(400)
        ->assertJsonStructure([
            'status',
            'message',
            'errors' => [
                'expires_in'
            ]
        ]);
    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?page=pere");
    $response->assertStatus(400)
        ->assertJsonStructure([
            'status',
            'message',
            'errors' => [
                'page'
            ]
        ]);


    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?page=-10");
    $response->assertStatus(400)
        ->assertJsonStructure([
            'status',
            'message',
            'errors' => [
                'page'
            ]
        ]);

    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?limit=ere");
    $response->assertStatus(400)
        ->assertJsonStructure([
            'status',
            'message',
            'errors' => [
                'limit'
            ]
        ]);

    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?limit=-30");
    $response->assertStatus(400)
        ->assertJsonStructure([
            'status',
            'message',
            'errors' => [
                'limit'
            ]
        ]);

    $max_limit_exceed = Constants\Constants::MAX_ITEMS_LIMIT + 1;

    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?limit={$max_limit_exceed}");
    $response->assertStatus(400)
        ->assertJsonStructure([
            'status',
            'message',
            'errors' => [
                'limit'
            ]
        ]);
});

test('Message Channel retrieval fails if user is not channel owner', function () {
    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?expires_in=7");
    $response->assertStatus(401);
});


test('Pagination works', function () {

    $this->be($this->user);
    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?page=1&limit=2");
    $subscribers = $response->getData()->data->subscribers;
    $this->assertTrue(count($subscribers) === 2);
    $this->assertArrayHasObjectWithElementValue($subscribers, $this->member1, 'channel_user_id');

    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?page=2&limit=2");
    $subscribers = $response->getData()->data->subscribers;
    $this->assertTrue(count($subscribers) === 1);
    $this->assertArrayHasObjectWithElementValue($subscribers, $this->member1, 'channel_user_id');
});

test('Filter by subscription expiring  works', function () {


    $member4 = Models\MessageChannelMember::factory(
        [
            'message_channel_id' => $this->messageChannel->id,
            'channel_user_id' => 122422323334
        ]
    )->create();
    $subscription_with_one_week_left = Models\MessageChannelMemberSubscription::factory(
        [
            'message_channel_id' => $this->messageChannel->id,
            'channel_user_id' => $member4->channel_user_id,
            'end' => now()->addDays(6),
        ]
    )->wallet()->create();
    $member5 = Models\MessageChannelMember::factory(
        [
            'message_channel_id' => $this->messageChannel->id,
            'channel_user_id' => 12242232223334
        ]
    )->create();
    $subscription_with_two_weeks_left = Models\MessageChannelMemberSubscription::factory(
        [
            'message_channel_id' => $this->messageChannel->id,
            'channel_user_id' => $member5->channel_user_id,
            'end' => now()->addDays(13),
        ]
    )->wallet()->create();
    $this->be($this->user);

    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?expires_in=7");
    $subscribers = $response->getData()->data->subscribers;
    $this->assertTrue(count($subscribers) === 1);
    $this->assertArrayHasObjectWithElementValue($subscribers, $this->member1, 'channel_user_id');

    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?expires_in=14");
    $subscribers = $response->getData()->data->subscribers;
    $this->assertTrue(count($subscribers) === 2);
    $this->assertArrayHasObjectWithElementValue($subscribers, $this->member1, 'channel_user_id');

    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?");
    $subscribers = $response->getData()->data->subscribers;
    $this->assertTrue(count($subscribers) === 5);
    $this->assertArrayHasObjectWithElementValue($subscribers, $this->member1, 'channel_user_id');
});


test('filter by keywords work', function () {

    $this->be($this->user);
    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?keyword=hotmail");
    $response->assertStatus(200);
    $subscribers = $response->getData()->data->subscribers;
    $this->assertEquals(count($subscribers), 1);
    $this->assertArrayHasObjectWithElementValue($subscribers, $this->member1, 'channel_user_id');


    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?keyword=dougl");
    $response->assertStatus(200);
    $subscribers = $response->getData()->data->subscribers;
    $this->assertEquals(count($subscribers), 1);
    $this->assertArrayHasObjectWithElementValue($subscribers, $this->member1, 'channel_user_id');

    $response = $this->json('GET', "/api/v1/message-channels/subscribers/{$this->messageChannel->id}?keyword=leslie");
    $response->assertStatus(200);
    $subscribers = $response->getData()->data->subscribers;
    $this->assertEquals(count($subscribers), 2);
    $this->assertArrayHasObjectWithElementValue($subscribers, $this->member1, 'channel_user_id');
});
