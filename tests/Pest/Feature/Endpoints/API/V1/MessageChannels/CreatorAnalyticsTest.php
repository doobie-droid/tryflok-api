<?php

use App\Models;
use Tests\MockData;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $this->messageChannel = Models\MessageChannel::factory()->create([
        'user_id' => $this->user->id,
    ]);
    $this->price = $this->messageChannel->prices()->create([
        'amount' => 1,
        'interval' => 'monthly',
        'interval_amount' => 1,
    ]);

    $this->messageChannel2 = Models\MessageChannel::factory()->create([
        'user_id' => $this->user->id,
    ]);
    $this->price = $this->messageChannel2->prices()->create([
        'amount' => 1,
        'interval' => 'monthly',
        'interval_amount' => 1,
    ]);

    $this->start = now();
    $this->cloneOfStart = clone $this->start;
    $this->end = $this->cloneOfStart->add($this->price->interval_amount, 'month');
});

test('get analytics for message channel works', function () {
    $curr_subs = Models\MessageChannelMemberSubscription::factory()->wallet()->count(7)->create([
        'message_channel_id' => $this->messageChannel->id,
        'auto_renew' => 0,
        'start' => $this->start,
        'end' => $this->end,
    ]);

    $prev_subs = Models\MessageChannelMemberSubscription::factory()->flutterwave()->count(12)->create([
        'message_channel_id' => $this->messageChannel->id,
        'auto_renew' => 0,
        'start' => $this->start,
        'end' => $this->end,
        'created_at' => now()->subMonth(),
    ]);

    $curr_revenue = Models\Revenue::factory()
        ->count(6)
        ->create([
            'revenueable_type' => 'App\\Models\\MessageChannel',
            'revenueable_id' => $this->messageChannel->id,
            'revenue_from' => 'message channel subscription',
            'user_id' => $this->user->id,
            'amount' => 33
        ]);

    $prev_revenue = Models\Revenue::factory()
        ->count(14)
        ->create([
            'revenueable_type' => 'App\\Models\\MessageChannel',
            'revenueable_id' => $this->messageChannel->id,
            'revenue_from' => 'message channel subscription',
            'user_id' => $this->user->id,
            'created_at' => now()->subMonth(),
            'amount' => 20
        ]);

    $response = $this->json('GET', "/api/v1/message-channels/analytics/{$this->messageChannel->id}");
    $response->assertStatus(200)
        ->assertJsonStructure(MockData\MessageChannel::generateStandardGetMessageChannelAnalyticsResponse());

    $current_month_revenue = $curr_revenue->count() * 33;
    $previous_month_revenue = $prev_revenue->count() * 20;
    $current_month_subscriptions = $curr_subs->count();
    $previous_month_subscriptions = $prev_subs->count();

    $this->assertEquals($current_month_revenue, $response->getData()->data->current_month_revenues);
    $this->assertEquals($previous_month_revenue, $response->getData()->data->previous_month_revenues);
    $this->assertEquals($current_month_subscriptions, $response->getData()->data->current_month_subscriptions);
    $this->assertEquals($previous_month_subscriptions, $response->getData()->data->previous_month_subscriptions);
});

// it('works for many message channel', function () {
//     $curr_subs = Models\MessageChannelMemberSubscription::factory()->wallet()->count(7)->create([
//         'message_channel_id' => $this->messageChannel->id,
//         'auto_renew' => 0,
//         'start' => $this->start,
//         'end' => $this->end,
//     ]);
//     $curr_subs2 = Models\MessageChannelMemberSubscription::factory()->stripe()->count(9)->create([
//         'message_channel_id' => $this->messageChannel2->id,
//         'auto_renew' => 0,
//         'start' => $this->start,
//         'end' => $this->end,
//     ]);

//     $prev_subs = Models\MessageChannelMemberSubscription::factory()->flutterwave()->count(12)->create([
//         'message_channel_id' => $this->messageChannel->id,
//         'auto_renew' => 0,
//         'start' => $this->start,
//         'end' => $this->end,
//         'created_at' => now()->subMonth(),
//     ]);

//     $prev_subs2 = Models\MessageChannelMemberSubscription::factory()->flutterwave()->count(1)->create([
//         'message_channel_id' => $this->messageChannel2->id,
//         'auto_renew' => 0,
//         'start' => $this->start,
//         'end' => $this->end,
//         'created_at' => now()->subMonth(),
//     ]);

//     $curr_revenue = Models\Revenue::factory()
//         ->count(6)
//         ->create([
//             'revenueable_type' => 'App\\Models\\MessageChannel',
//             'revenueable_id' => $this->messageChannel->id,
//             'revenue_from' => 'message channel subscription',
//             'user_id' => $this->user->id,
//             'amount' => 33
//         ]);
//     $curr_revenue2 = Models\Revenue::factory()
//         ->count(3)
//         ->create([
//             'revenueable_type' => 'App\\Models\\MessageChannel',
//             'revenueable_id' => $this->messageChannel2->id,
//             'revenue_from' => 'message channel subscription',
//             'user_id' => $this->user->id,
//             'amount' => 45
//         ]);

//     $prev_revenue = Models\Revenue::factory()
//         ->count(14)
//         ->create([
//             'revenueable_type' => 'App\\Models\\MessageChannel',
//             'revenueable_id' => $this->messageChannel->id,
//             'revenue_from' => 'message channel subscription',
//             'user_id' => $this->user->id,
//             'created_at' => now()->subMonth(),
//             'amount' => 20
//         ]);

//     $prev_revenue2 = Models\Revenue::factory()
//         ->count(14)
//         ->create([
//             'revenueable_type' => 'App\\Models\\MessageChannel',
//             'revenueable_id' => $this->messageChannel2->id,
//             'revenue_from' => 'message channel subscription',
//             'user_id' => $this->user->id,
//             'created_at' => now()->subMonth(),
//             'amount' => 22
//         ]);

//     $response = $this->json('GET', "/api/v1/message-channels/");
//     $response->assertStatus(200)
//         ->assertJsonStructure(MockData\MessageChannel::generateStandardGetMessageChannelAnalyticsResponse());

//     $current_month_revenue = ($curr_revenue->count() * 33) + ($curr_revenue2->count() * 45);
//     $previous_month_revenue = ($prev_revenue->count() * 20) + ($prev_revenue2->count() * 22);
//     $current_month_subscriptions = $curr_subs->count() + $curr_subs2->count();
//     $previous_month_subscriptions = $prev_subs->count() + $prev_subs2->count();

//     $this->assertEquals($current_month_revenue, $response->getData()->data->current_month_revenues);
//     $this->assertEquals($previous_month_revenue, $response->getData()->data->previous_month_revenues);
//     $this->assertEquals($current_month_subscriptions, $response->getData()->data->current_month_subscriptions);
//     $this->assertEquals($previous_month_subscriptions, $response->getData()->data->previous_month_subscriptions);
// });
