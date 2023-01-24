<?php

use App\Constants;
use App\Models;
use Tests\MockData;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
});


test('verify email address via token works for valid token', function () {
    $this->user->email_token = Str::random(16) . 'YmdHis';
    $this->user->save();

    $request = [
        'token' => $this->user->email_token,
    ];
    $response = $this->json('PATCH', '/api/v1/auth/email', $request);
     $response->assertStatus(200)
        ->assertJsonStructure(MockData\User::STANDARD_USER_RESPONSE_STRUCTURE);

    $this->assertDatabaseHas('users', [
        'id' => $this->user->id,
        'email_verified'=>1,
        'email_token'=>''
    ]);

});

test('verify email address via token  does not work for invalid token', function () {
    $valid_token = Str::random(16) . 'YmdHis';
    $this->user->email_token = $valid_token;
    $this->user->save();

    $request = [
        'token' => Str::random(16) . 'YmdHis',
    ];
    $response = $this->json('PATCH', '/api/v1/auth/email', $request);
    $response->assertStatus(400)->assertJson([
        "message" => "Token has expired",
    ]);
    

    $this->assertDatabaseHas('users', [
        'id' => $this->user->id,
        'email_token' => $valid_token
    ]);
});
