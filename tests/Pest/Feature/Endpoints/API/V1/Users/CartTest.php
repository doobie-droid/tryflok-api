<?php

use App\Models;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $this->content = Models\Content::factory()->create();
    $this->collection = Models\Collection::factory()->create();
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


    $this->post_response = $this->json('POST', "/api/v1/account/cart", $this->request);
});

test('Items can be added to cart', function () {

    $this->post_response->assertStatus(200);

    for ($counter = 0; $counter < 2; $counter++) {
        $this->assertDatabaseHas('carts', [
            'user_id' => $this->user->id,
            'cartable_id' => $this->request['items'][$counter]['id'],
            'cartable_type' => $this->request["items"][$counter]["type"],
            'quantity' => 1,
            'status' => 'in-cart'
        ]);
    };
});

test('Items can be gotten from cart', function () {

    $response = $this->json('GET', "/api/v1/account/cart");
    $cartable_type = $response->getData()->data->cart[0]->cartable_type;
    $cartable_id = $response->getData()->data->cart[0]->cartable_id;
    if ($cartable_type === 'content') {
        $this->assertEquals($cartable_id, $this->content->id);
    } else {
        $this->assertEquals($cartable_id, $this->collection->id);
    }
});



test('Items can be removed from cart', function () {

    $request = [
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
    
    $response = $this->json('DELETE', "/api/v1/account/cart",$request);
    $response->assertStatus(200);

    for ($counter = 0; $counter < 2; $counter++) {
        $this->assertDatabaseMissing('carts', [
            'user_id' => $this->user->id,
            'cartable_id' => $this->request['items'][$counter]['id'],
            'cartable_type' => $this->request["items"][$counter]["type"],
            'quantity' => 1,
            'status' => 'in-cart'
        ]);
    };
});
