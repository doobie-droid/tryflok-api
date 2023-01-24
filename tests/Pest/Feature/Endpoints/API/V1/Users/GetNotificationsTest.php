<?php

use App\Models;
use App\Constants\Constants;

test('Get Notifications works', function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);

    $current_page = rand(1, 10);
    $items_per_page = rand(1, Constants::MAX_ITEMS_LIMIT);
    $response = $this->json("GET", "/api/v1/account/notifications?page={$current_page}&limit={$items_per_page}");
    $response->assertStatus(200)->assertJson([
        "message" => "Notifications retrieved successfully",
        "data"=>[
        "current_page"=>$current_page,
        "items_per_page"=>$items_per_page,
        ]
    ]);

});
