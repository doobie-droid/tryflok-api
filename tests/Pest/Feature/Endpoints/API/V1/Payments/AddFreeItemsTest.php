<?php

use App\Models;




beforeEach(function () {

    $this->user = Models\User::factory()->create();
    $this->be($this->user);

    $this->user_2 = Models\User::factory()->create();
    $this->collection = Models\Collection::factory()
        ->for($this->user_2, 'owner')
        ->digiverse()
        ->create();
});


test("Collection queued to be added to user library", function () {

    $request = [
        "items" => [
            [
                "id" => $this->collection->id,
                "type" => "collection",
                "price" => [
                    "amount" => 0,
                    "id" => $this->collection->prices()->first()->id,
                    "interval" => "monthly",
                    "interval_amount" => 1
                ]
            ]
        ]
    ];
    $response = $this->json('POST', '/api/v1/payments/free', $request);
    $response->assertStatus(202);

    $this->assertDatabaseHas('carts', [
        'user_id' => $this->user->id,
        'cartable_id' => $request['items'][0]['id'],
        'cartable_type' => $request['items'][0]['type'],
        'quantity' => 1,
        'checked_out' => 1,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('payments', [
        'payer_id' => $this->user->id,
        'payee_id' => $this->user_2->id,
        'amount' => $request['items'][0]['price'],
        'payment_processor_fee' => 0,
        'provider' => 'local',
    ]);

    $this->assertDatabaseHas('userables', [
        'user_id' => $this->user->id,
        'status' => 'available',
        'userable_type' => $request['items'][0]['type'],
        'userable_id' => $request['items'][0]['id'],
    ]);

    $parentUserable = Models\Userable::where('userable_type', $request['items'][0]['type'])->where('userable_id', $request['items'][0]['id'])->where('user_id', $this->user->id)->whereNull('parent_id')->first();

    // check if subscription was created for collection since it is a monthly payment

    $this->assertDatabaseHas('subscriptions', [
        'userable_id' => $parentUserable->id,
        'price_id' => $request['items'][0]['price']['id'],
        'auto_renew' => 1,
    ]);


    


});
