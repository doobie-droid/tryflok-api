<?php


use App\Models;
use Illuminate\Support\Str;

beforeEach(function () {

    $this->user = Models\User::factory()->create();
    $this->be($this->user);
});


test("Stripe payment account fails for invalid user", function () {

    $user_id =Str::uuid();
    $country_id = 'US';
    $response = $this->json('GET', "/api/v1/payments/stripe/connect?id={$user_id}&country={$country_id}");


    $response->assertStatus(400);
});

test("Stripe payment account fails when user country does not use stripe", function () {

    $country_id = 'NGN';
    $response = $this->json('GET', "/api/v1/payments/stripe/connect?id={$this->user->id}&country={$country_id}");


    $response->assertStatus(400);
});
