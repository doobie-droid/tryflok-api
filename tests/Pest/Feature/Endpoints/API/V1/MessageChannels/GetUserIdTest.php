<?php

use Tests\MockData;

test('User Id can be retrieved programmatically for Discord', function () {


    stub_request('https://discord.com/api/oauth2/token', MockData\MessageChannel::getUserAccessToken());
    stub_request('https://discord.com/api/users/@me', MockData\MessageChannel::getUserDetails());

    $request = [
        'code' => 'aNoLsPmx5csyptWM2XcbdzTYn6FTZD',

    ];

    $response = $this->json('POST', '/api/v1/message-channels/discord/user', $request);

    $response->assertStatus(200);
});

test('User Id retrieval fails when invalid access code is entered', function () {

    stub_request('https://discord.com/api/oauth2/token', ["error" => "invalid_grant"]);

    $request = [
        'code' => 'aNoLsPmx5csyptWM2XcbdzTYn6FTZDe',

    ];

    $response = $this->json('POST', '/api/v1/message-channels/discord/user', $request);


    $response->assertStatus(400);
});
