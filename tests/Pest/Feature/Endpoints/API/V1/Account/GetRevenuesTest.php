<?php

use App\Models;


test('Get revenues works when user is signed in', function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $response = $this->json('GET', '/api/v1/account/revenues?page=1&limit=10');


    $response->assertStatus(200);
});

