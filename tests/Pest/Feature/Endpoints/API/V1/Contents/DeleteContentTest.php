<?php

use App\Models;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $this->digiverse = Models\Collection::factory()
        ->for($this->user, 'owner')
        ->digiverse()
        ->create();
    $this->content = Models\Content::factory()
        ->for($this->user, 'owner')
        ->audio()->create();
});


test('Content Deletion works when user owns content', function () {

    $response = $this->json('DELETE', "/api/v1/contents/{$this->content->id}");
    $response->assertStatus(200);
    $this->assertSoftDeleted($this->content);
});

test('Content Deletion fails when user does not own content', function () {

    $user2 = Models\User::factory()->create();
    $this->be($user2);

    $response = $this->json('DELETE', "/api/v1/contents/{$this->content->id}");
    $response->assertStatus(400);
    $this->assertNotSoftDeleted($this->content);
});

test('Content Deletion fails when content has active purchases', function () {

    //User 2 pays for content
    $user2 = Models\User::factory()->create();
    $this->paid_content = Models\Userable::factory()
        ->for($user2, 'user')
        ->for($this->content, 'content')
        ->create();
    $response = $this->json('DELETE', "/api/v1/contents/{$this->content->id}");
    $response->assertStatus(400);
    $this->assertNotSoftDeleted($this->content);
});


test('Content Archival works when user owns content', function () {

    $start_time = time();
    $response = $this->json('DELETE', "/api/v1/contents/{$this->content->id}/archive");
    $response->assertStatus(200);
    $content = Models\Content::where('id', $this->content->id)->first();
    $this->assertGreaterThanOrEqual($start_time, strtotime($content->archived_at)); 
});

test('Content Archival fails when user does not own content', function () {

    $user2 = Models\User::factory()->create();
    $this->be($user2);
    $response = $this->json('DELETE', "/api/v1/contents/{$this->content->id}/archive");
    $response->assertStatus(400);
 
});
