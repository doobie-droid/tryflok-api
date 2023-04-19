<?php

use App\Models;
use App\Mail\MessageChannel\SubscriptionManageMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;



beforeEach(function () {
    $this->configuration = Models\Configuration::factory()->naira_to_dollar()->create();
    Mail::fake();
});

test('User is informed of subscription renewal 3 days to the end of subscription', function () {
    $messageChannel = Models\MessageChannel::factory()->create();
    $channelMember = Models\MessageChannelMember::factory()->create([
        'name' => 'Douglas Leslie',
        'message_channel_id' => $messageChannel->id,
        'email' => 'lesliedouglas23@gmail.com'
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
            'start' => now()->subMonth(),
            'end' => now()->addDays(3),
        ]);



    $this->artisan('flok:remind-user-subscription-status')->assertSuccessful();



    Mail::assertSent(SubscriptionManageMail::class);
});
