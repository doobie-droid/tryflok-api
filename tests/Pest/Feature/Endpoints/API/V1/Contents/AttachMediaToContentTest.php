<?php

use App\Models;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $this->content = Models\Content::factory()
        ->for($this->user, 'owner')
        ->create();
    $this->asset_0 = Models\Asset::factory()->create();
    $this->asset_1 = Models\Asset::factory()->create();
});

test('contribute to challenge fails for invalid inputs', function () {

    $request = [
        "asset_ids" => [
            0 => $this->asset_0->id, 
            1 => $this->asset_1->id
        ]
    ];
    $response = $this->json('POST', "/api/v1/contents/{$this->content->id}/attach-media",$request);
    $response->assertStatus(200);
    for ($counter = 0; $counter <= 1; $counter++) {
        $asset = "asset_{$counter}";
        $this->assertDatabaseHas('assetables', [
            'purpose' => 'attached-media',
            'asset_id' => $this->$asset->id,
            'assetable_id' => $this->content->id
        ]);
    }
    
});
