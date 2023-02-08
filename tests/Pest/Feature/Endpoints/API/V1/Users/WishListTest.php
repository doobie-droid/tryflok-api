<?php

use App\Models;

beforeEach(function () {

    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $this->content = Models\Content::factory()->create();
    $this-> collection = Models\Collection::factory()->create();

    $this->request =  [
        "items" => [
            0 => [
                "id" => $this->content->id,
                "type" => "content"

            ],
            1 => [
                "id" => $this->collection->id,
                "type" => "collection"
            ]
        ]
    ];


    $this->post_response = $this->json('POST', "/api/v1/account/wishlist", $this->request);
});

test('Items can be added to wishlist', function () {

    $this->post_response->assertStatus(200);


    for ($counter = 0; $counter < 2; $counter++) {
        $this->assertDatabaseHas('userables', [
            'user_id' => $this->user->id,
            'status' => 'wishlist',
            'userable_type' => $this->request["items"][$counter]["type"],
            'userable_id' => $counter === 0 ? $this->content->id : $this->collection->id,
        ]);
    }
});

test('Items can be gotten from wishlist', function () {

    $this->get_response = $this->json('GET', "/api/v1/account/wishlist", );
    $this->get_response->assertStatus(200);
});


test('Items can be removed from wishlist', function () {

    $this->delete_response = $this->json('DELETE', "/api/v1/account/wishlist", $this->request);
    $this->delete_response->assertStatus(200);


    for ($counter = 0; $counter < 2; $counter++) {
        $this->assertDatabaseMissing('userables', [
            'user_id' => $this->user->id,
            'status' => 'wishlist',
            'userable_type' => $this->request["items"][$counter]["type"],
            'userable_id' => $counter === 0 ? $this->content->id : $this->collection->id,
        ]);
    }
});
