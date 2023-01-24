<?php

use App\Models;
use App\Constants;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
});


test('Get all approvals fails for NON Administrative users', function () {

    $response = $this->json('GET', '/api/v1/approvals');

    $response->assertStatus(400)->assertJson([
        "message" => "Only administrators can view this data",
    ]);

});


test('Get all approvals works for ADMIN Users', function () {

    $this->user->assignRole(Constants\Roles::ADMIN);
    $response = $this->json('GET', '/api/v1/approvals');

    $response->assertStatus(200)->assertJson([
        "message" => "Approvals retrieved successfully",
    ]);

    $this->user->assignRole(Constants\Roles::SUPER_ADMIN);
});

test('Get all approvals works for Super Admin Users', function () {

    $this->user->assignRole(Constants\Roles::SUPER_ADMIN);
    $response = $this->json('GET', '/api/v1/approvals');

    $response->assertStatus(200)->assertJson([
        "message" => "Approvals retrieved successfully",
    ]);

    
});