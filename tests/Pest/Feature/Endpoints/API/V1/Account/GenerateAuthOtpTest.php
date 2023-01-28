<?php

use App\Models;


test('Generate otp works when user is signed in', function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $response = $this->json('GET', '/api/v1/account/auth-otp');

    $response->assertStatus(200);

});

test('Generate otp fails when user is not signed in', function () {

    $this->user = Models\User::factory()->create();
    $response = $this->json('GET', '/api/v1/account/auth-otp');

    $response->assertStatus(401);
});
