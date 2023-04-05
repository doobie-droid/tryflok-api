<?php 

use App\Models;
use Tests\MockData;

beforeEach(function() {
    $this->user = Models\User::factory()->create();
    $this->request = [
        'group_name' => 'A telegram group',
        'provider' => 'telegram',
        'type' => 'group',
        'price' => [
            'amount' => 10,
        ],
        'currency' => 'USD',
    ];
    $this->bot_token = config('messageChannels.providers.telegram.bot_token');
    $this->group_id = -123456789;
    $this->group_name = 'A telegram group';
});

test('create message channel works for telegram', function() {
    $this->be($this->user);
    stub_request("https://api.telegram.org/bot{$this->bot_token}/getUpdates", [
            'ok' => 'true',
            'result' => [
                [
                'update_id' => 548119114,
                'message' => [
                    'message_id' => 21,
                    'from' => [
                        'id' => 6077378613,
                        'is_bot'=> false,
                        'first_name' => 'Charles',
                        'last_name' => 'Agate',
                        'username' => 'the_charley'
                    ],
                    'chat' => [
                        'id' => $this->group_id,
                        'title' => $this->group_name,
                        'username' => 'newdumm',
                        'type' => 'supergroup'
                    ],
                ]
                ] 
        ]      
    ]);

    $response = $this->json('POST', '/api/v1/message-channels', $this->request);
    $response->assertStatus(200)->assertJson([
        'message' => 'Channel creation was successful',
    ]);

    $this->assertDatabaseHas('message_channels', [
        'group_channel_id' => $this->group_id,
        'group_name' => $this->group_name,
        'user_id' => $this->user->id,
        'provider' => $this->request['provider'],
        'type' => $this->request['type'],
    ]);
});