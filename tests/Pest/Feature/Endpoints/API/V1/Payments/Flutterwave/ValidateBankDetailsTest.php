<?php

use App\Models;
use Tests\MockData;
use Illuminate\Support\Facades\Mail;




test("Bank Details are validated via Flutterwave API", function () {

    $flutterwaveApiEndpoint = 'https://api.flutterwave.com/v3/accounts/resolve';
    stub_request($flutterwaveApiEndpoint, [
        "status" => "success",
        "message" => "Account details fetched",
        "data" => array(
            "account_number" => "21******89",
            "account_name" => "LESLIE NDUBUISI DOUGLAS"

        )
    ]);

    $response = $this->json('POST', '/api/v1/payments/flutterwave/validate-bank-details', [
        "account_number" => "21******89",
        "bank_code" => "057"
    ]);


    $response->assertStatus(200)->assertJson([
        "message" => "Account details resolved successfully",
        "data" => array("account_number" => "21******89", "account_name" => "LESLIE NDUBUISI DOUGLAS")
    ]);

});

