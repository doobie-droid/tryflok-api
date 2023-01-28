<?php

use App\Models;


beforeEach(function () {

    $this->user = Models\User::factory()->create();
    $this->be($this->user);

    $this->request = [
        "provider" => "flutterwave",
        "identifier" => "02172451124",
        "country_code" => "NG",
        "currency_code" => "NGN",
        "bank_name" => "GTBank Plc",
        "bank_code" => "058",
        "branch_code" => "0998",
        "branch_name" => "Adertiu"
    ];

    $this->patch_response = $this->json('POST', '/api/v1/account/payment-account', $this->request);
});

test('User can update their payment account', function () {


    $this->patch_response->assertStatus(200);
    $this->assertDatabaseHas('payment_accounts', [
        'user_id' => $this->user->id,
        "provider" => "flutterwave",
        "identifier" => "02172451124",
        "country_code" => "NG",
        "currency_code" => "NGN",
        "bank_name" => "GTBank Plc",
        "bank_code" => "058",
        "branch_code" => "0998",
        "branch_name" => "Adertiu"
    ]);
});


test('Get Payment account route works', function () {
    $response = $this->json('GET', '/api/v1/account/payment-account');

    $response->assertStatus(200);
});


test('User can delete their payment account', function () {

    $request = [
        "accounts" => [
            $this->patch_response->getData()->data->payment_account->id
        ]
    ];
    $response = $this->json('DELETE', '/api/v1/account/payment-account', $request);

    $this->assertDatabaseMissing('payment_accounts', [
        'user_id' => $this->user->id,
        "provider" => "flutterwave",
        "identifier" => "02172451124",
        "branch_code" => "0998",
        "branch_name" => "Adertiu"
    ]);

    $response->assertStatus(200);
});
