<?php

use App\Models;


beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
});


test('import asset from third party works', function () {


    $request = [
        "items" => [
            0 => [
                "provider" => "youtube",
                "url" => "https://www.youtube.com/watch?v=jsI43div0vc",
                "type" => "live-video"
            ]
        ]
    ];
    $response = $this->json('POST', '/api/v1/assets/third-party', $request);
    $response->assertStatus(200)->assertJson([
        "message" => "Assets have been created successfully.",
    ]);

    $this->assertDatabaseHas('assets', [
        "url" => "https://youtube.com/embed/jsI43div0vc",
        "storage_provider" => "youtube",
        "storage_provider_id" => "jsI43div0vc",
        "asset_type" => "live-video"
    ]);
});

