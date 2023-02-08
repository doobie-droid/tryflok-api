<?php

use App\Models;

test('Purchased Items are displayed', function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $response = $this->json('GET', "/api/v1/account/purchased-items");
    $response->assertStatus(200);
 
    
});