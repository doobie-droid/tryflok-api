<?php

use App\Models;
use Google\Service\Bigquery\Model;
use Tests\MockData;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->telegram_group_name = 'A telegram group';
    $this->discord_group_name = 'A discord group';
    $this->telegram_group_id = -123456789;
    $this->telegram_channel_user_id = '6077378613';
    $this->discord_group_id =
        "782173275102380033";
    $this->telegram_request = [
        'group_name' => $this->telegram_group_name,
        'provider' => 'telegram',
        'channel_user_id' => $this->telegram_channel_user_id,
        'type' => 'group',
        'price' => [
            'amount' => 10,
        ],
        'currency' => 'USD',
    ];
    $this->discord_request =   [
        'group_name' => $this->discord_group_name,
        "group_id" => $this->discord_group_id,
        'provider' => 'discord',
        'type' => 'group',
        'price' => [
            'amount' => 10,
        ],
        'currency' => 'USD',
    ];
    $this->bot_token = config('messageChannels.providers.telegram.bot_token');
});

test('create message channel works for telegram', function () {
    $this->be($this->user);
    stub_request("https://api.telegram.org/bot{$this->bot_token}/getUpdates", [
        'ok' => 'true',
        'result' => [
            [
                'update_id' => 548119114,
                'message' => [
                    'message_id' => 21,
                    'from' => [
                        'id' => $this->telegram_channel_user_id,
                        'is_bot' => false,
                        'first_name' => 'Charles',
                        'last_name' => 'Agate',
                        'username' => 'the_charley'
                    ],
                    'chat' => [
                        'id' => $this->telegram_group_id,
                        'title' => $this->telegram_group_name,
                        'username' => 'newdumm',
                        'type' => 'supergroup'
                    ],
                ]
            ]
        ]
    ]);

    $response = $this->json('POST', '/api/v1/message-channels', $this->telegram_request);
    $response->assertStatus(200)->assertJson([
        'message' => 'Channel creation was successful',
    ]);

    $this->assertDatabaseHas('message_channels', [
        'group_channel_id' => $this->telegram_group_id,
        'group_name' => $this->telegram_group_name,
        'user_id' => $this->user->id,
        'provider' => $this->telegram_request['provider'],
        'type' => $this->telegram_request['type'],
    ]);
});

test('create message channel works for discord', function () {
    $this->be($this->user);
    stub_request("https://discord.com/api/guilds/{$this->discord_group_id}", MockData\MessageChannel::getGuildDetails());

    $response = $this->json('POST', '/api/v1/message-channels', $this->discord_request);
    $response->assertStatus(200)->assertJson([
        'message' => 'Channel creation was successful',
    ]);

    //the name of the group should reflect the name of the discord server
    $this->assertDatabaseHas('message_channels', [
        'group_channel_id' => $this->discord_group_id,
        'group_name' => MockData\MessageChannel::getGuildDetails()['name'],
        'user_id' => $this->user->id,
        'provider' => $this->discord_request['provider'],
        'type' => $this->discord_request['type'],
    ]);
});

test('cover picture attachment works for message channel', function () {
    $this->be($this->user);
    stub_request("https://discord.com/api/guilds/{$this->discord_group_id}", MockData\MessageChannel::getGuildDetails());
    $image = Models\Asset::factory()->create();
    $discord_request =   [
        'group_name' => $this->discord_group_name,
        "group_id" => $this->discord_group_id,
        'provider' => 'discord',
        'type' => 'group',
        'cover' => [
            'asset_id' => $image->id
        ],
        'price' => [
            'amount' => 10,
        ],
        'currency' => 'USD',
    ];
    $response = $this->json('POST', '/api/v1/message-channels', $discord_request);
    $response->assertStatus(200)->assertJson([
        'message' => 'Channel creation was successful',
    ]);

    //the name of the group should reflect the name of the discord server
    $this->assertDatabaseHas('message_channels', [
        'group_channel_id' => $this->discord_group_id,
        'group_name' => MockData\MessageChannel::getGuildDetails()['name'],
        'user_id' => $this->user->id,
        'provider' => $this->discord_request['provider'],
        'type' => $this->discord_request['type'],
    ]);

    $this->assertDatabaseHas('assetables', [
        'asset_id'    =>    $image->id,
        'assetable_id' => $response->getData()->data->message_channel->id,
        'assetable_type'    =>    Models\MessageChannel::class
    ]);
});
