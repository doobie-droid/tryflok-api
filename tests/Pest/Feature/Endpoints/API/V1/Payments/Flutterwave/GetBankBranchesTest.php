<?php


test("Bank Branches are gotten via the flutterwave api", function () {


    $bank_id = 761;
    $flutterwaveApiEndpoint = "https://api.flutterwave.com/v3/banks/{$bank_id}/branches";
    $request = [
        'status' => 'success',
        'message' => 'Bank branches fetched successfully',
        'data' => [
            0 => [
                'id' => 2402,
                'branch_code' => '2006228LFZ',
                'branch_name' => 'UNITED BANK FOR AFRICA (GHANA) LTD',
                'swift_code' => null,
                'bic' => null,
                'bank_id' => 761
            ]
        ]
    ];
    stub_request($flutterwaveApiEndpoint, $request);

    $response = $this->json('GET', '/api/v1/payments/flutterwave/banks/branches?id=761');


    $response->assertStatus(200);
});
