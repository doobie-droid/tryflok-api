<?php

use App\Models;


test('Generate payouts works when user is signed in', function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $response = $this->json('GET', '/api/v1/account/payout?page=1&limit=10');


    $response->assertStatus(200);
});

test('Get payout fails when the user is not signed in', function () {

    $this->user = Models\User::factory()->create();
    $response = $this->json('GET', '/api/v1/account/payout');
    // dd($response);

    $response->assertStatus(401);
});
