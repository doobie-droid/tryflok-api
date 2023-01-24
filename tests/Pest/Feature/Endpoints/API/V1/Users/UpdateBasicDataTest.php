<?php

use App\Models\User;
use App\Models\Asset;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->be($this->user);
    $this->asset = Asset::factory()->create();
});

test("User can change bio, date_of_birth, username and name", function () {


    $response = $this->json('POST', '/api/v1/account/profile', [
        "name" => "Test Name",
        "username" => "test_username",
        "bio" => "Here lies a bio",
        "dob" => "2000-01-01",
        "profile_picture" => $this->asset->id
    ]);

    $response->assertStatus(200)->assertJson([
        "message" => "User updated successfully",
    ]);

    $this->assertDatabaseHas('users', [
        "name" => "Test Name",
        "username" => "test_username",
        "bio" => "Here lies a bio",
        "dob" => "2000-01-01",
    ]);
    $this->assertEquals($this->user->profile_picture->first()->id, $this->asset->id);
});


test("Username Update fails when username already exists", function () {

    $this->user2 = User::factory()->create();
    $this->user2->username = 'test_username';
    $this->user2->save();

    $response = $this->json('POST', '/api/v1/account/profile', [
        "name" => "Test Name",
        "username" => $this->user2->username,
        "profile_picture" => $this->asset->id
    ]);

    $response->assertStatus(400)->assertJson([
        "message" => "Username is already taken",
    ]);
});

