<?php
use App\Models\User;

test("Get Transactions route returns transactions", function () {


    $this->user = User::factory()->create();
    $this->be($this->user);

    $this->user->wallet()->create([]);

    $response = $this->json('GET', '/api/v1/account/wallet-transactions');


    $response->assertStatus(200)->assertJson([
        "message" => "Transactions retrieved successfully",
    ]);
});
