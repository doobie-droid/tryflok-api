<?php

use App\Models;
use Illuminate\Support\Str;


beforeEach(function () {

    $this->user = Models\User::factory()->create();
    $this->be($this->user);
});

test('refer users does not accept invalid user names', function () {
    $request = [
        "username" => Str::uuid() . "invalid_username"
    ];
    $response = $this->json('POST', '/api/v1/account/referrer', $request);

    $response->assertStatus(400);
});

test('user not allowed to add themselves as referrers', function () {
    $request = [
        "username" => $this->user->username
    ];
    $response = $this->json('POST', '/api/v1/account/referrer', $request);
    $response->assertStatus(400);
});

test('user allowed to add another existing user as referrer', function () {
    $this->user_2 = Models\User::factory()->create();
    $request = [
        "username" => $this->user_2->username
    ];
    $response = $this->json('POST', '/api/v1/account/referrer', $request);
    $response->assertStatus(200);
    $this->assertDatabaseHas('users', [
        'id' => $this->user->id,
        'referrer_id' => $this->user_2->id,

    ]);
});
