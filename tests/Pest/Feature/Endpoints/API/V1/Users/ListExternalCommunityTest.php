<?php

use App\Models;

test('list external community works', function()
{
    $user = Models\User::factory()->create();
    $this->be($user);
    $externalCommunity = Models\ExternalCommunity::factory()
    ->count(50)
    ->create([
        'user_id' => $user->id,
    ]);
    $response = $this->json('GET', "/api/v1/external-community");
    $response->assertStatus(200);    
});

it('does not work if user is not signed in', function()
{
    $user = Models\User::factory()->create();
    $externalCommunity = Models\ExternalCommunity::factory()
    ->count(10)
    ->create([
        'user_id' => $user->id,
    ]);
    $response = $this->json('GET', "/api/v1/external-community");
    $response->assertStatus(401);   
});

test('pagination works', function()
{
        $user = Models\User::factory()
        ->create();
        $this->be($user);
        $user1 = Models\User::factory()
        ->create();
        $user2 = Models\User::factory()
        ->create();
        $user3 = Models\User::factory()
        ->create();

        $externalCommunity1 = Models\ExternalCommunity::create([
            'user_id' => $user->id,
            'name' => $user1->name,
            'email' => $user1->email,
        ]);

        $externalCommunity2 = Models\ExternalCommunity::create([
            'user_id' => $user->id,
            'name' => $user2->name,
            'email' => $user2->email,
        ]);

        $externalCommunity3 = Models\ExternalCommunity::create([
            'user_id' => $user->id,
            'name' => $user3->name,
            'email' => $user3->email,
        ]);

        $response = $this->json('GET', "/api/v1/external-community?page=1&limit=2");
        $response->assertStatus(200);
        $externalCommunity = $response->getData()->data->externalCommunity;
        $this->assertTrue(count($externalCommunity) === 2);
        $this->assertArrayHasObjectWithElementValue($externalCommunity, $externalCommunity1, 'user_id');
        $this->assertArrayHasObjectWithElementValue($externalCommunity, $externalCommunity2, 'user_id');

       $response = $this->json('GET', "/api/v1/external-community?page=2&limit=2");
        $response->assertStatus(200);
        $externalCommunity = $response->getData()->data->externalCommunity;
        $this->assertTrue(count($externalCommunity) === 1);
        $this->assertArrayHasObjectWithElementValue($externalCommunity, $externalCommunity3, 'user_id');
});