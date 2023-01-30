<?php

use App\Models;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $this->collection = Models\Collection::factory()
        ->for($this->user, 'owner')
        ->digiverse()
        ->create();
});


test('Collection Deletion works when user owns content', function () {

    $response = $this->json('DELETE', "/api/v1/collections/{$this->collection->id}");
    $response->assertStatus(200);
    $this->assertSoftDeleted($this->collection);
});

test('Collection Deletion fails when user does not own collection', function () {

    $user2 = Models\User::factory()->create();
    $this->be($user2);

    $response = $this->json('DELETE', "/api/v1/collections/{$this->collection->id}");
    $response->assertStatus(400);
    $this->assertNotSoftDeleted($this->collection);
});

test('Content Deletion fails when content has active purchases', function () {

    //User 2 pays for content
    $user2 = Models\User::factory()->create();
    $paid_collection = Models\Userable::factory()
        ->for($user2, 'user')
        ->for($this->collection, 'collection')
        ->create();
    $response = $this->json('DELETE', "/api/v1/collections/{$paid_collection->id}");
    $response->assertStatus(400);
    $this->assertNotSoftDeleted($this->collection);
});


test('Collection Archival works when user owns collection', function () {

    $start_time = time();
    $response = $this->json('DELETE', "/api/v1/collections/{$this->collection->id}/archive");
    $response->assertStatus(200);
    $collection = Models\Collection::where('id', $this->collection->id)->first();
    $this->assertGreaterThanOrEqual($start_time, strtotime($collection->archived_at));
});

test('Collection Archival fails when user does not own collection', function () {

    $user2 = Models\User::factory()->create();
    $this->be($user2);
    $response = $this->json('DELETE', "/api/v1/collections/{$this->collection->id}/archive");
    $response->assertStatus(400);
});
