<?php

use App\Models;
use Tests\MockData;
use App\Mail\MessageChannel\SubscriptionTerminationMail;
use Illuminate\Support\Facades\Mail;

test('remove user from telegram command works', function () {
    Mail::fake();
    $bot_token = config('messageChannels.providers.telegram.bot_token');
    $messageChannel = Models\MessageChannel::factory()->telegram()->create();
    $channelMember = Models\MessageChannelMember::factory()->create([
        'message_channel_id' => $messageChannel->id,
    ]);
    $memberSubscription = Models\MessageChannelMemberSubscription::factory()
        ->flutterwave()
        ->create([
            'message_channel_id' => $messageChannel->id,
            'channel_user_id' => $channelMember->channel_user_id,
            'amount' => 10,
            'start' => now()->subMonth(),
            'end' => now()->subDays(config('messageChannels.user.channel_removal')),
        ]);

    stub_request("https://api.telegram.org/bot{$bot_token}/kickChatMember", [
        'ok' => 'true',
        'result' => 'true',
    ]);

    $this->artisan('flok:remove-members-from-channel')->assertSuccessful();

    $this->assertDatabaseHas('message_channel_members', [
        'message_channel_id' => $messageChannel->id,
        'channel_user_id' => $channelMember->channel_user_id,
        'is_active' => 0,
    ]);

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $messageChannel->id,
        'channel_user_id' => $channelMember->channel_user_id,
        'status' => 'inactive',
    ]);
    Mail::assertSent(SubscriptionTerminationMail::class);
});


test('remove user from discord command works', function () {
    Mail::fake();
    $messageChannel = Models\MessageChannel::factory()->discord()->create();
    $channelMember = Models\MessageChannelMember::factory()->create([
        'message_channel_id' => $messageChannel->id,
    ]);
    $memberSubscription = Models\MessageChannelMemberSubscription::factory()
        ->flutterwave()
        ->create([
            'message_channel_id' => $messageChannel->id,
            'channel_user_id' => $channelMember->channel_user_id,
            'amount' => 10,
            'start' => now()->subMonth(),
            'end' => now()->subDays(config('messageChannels.user.channel_removal')),
        ]);

    $guild_id = $messageChannel->group_channel_id;
    $user_id = $channelMember->channel_user_id;


    $this->artisan('flok:remove-members-from-channel')->assertSuccessful();

    $this->assertDatabaseHas('message_channel_members', [
        'message_channel_id' => $messageChannel->id,
        'channel_user_id' => $channelMember->channel_user_id,
        'is_active' => 0,
    ]);

    $this->assertDatabaseHas('message_channel_member_subscriptions', [
        'message_channel_id' => $messageChannel->id,
        'channel_user_id' => $channelMember->channel_user_id,
        'status' => 'inactive',
    ]);
    Mail::assertSent(SubscriptionTerminationMail::class);
});
