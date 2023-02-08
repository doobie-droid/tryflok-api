<?php

use App\Models;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $this->digiverse = Models\Collection::factory()
        ->for($this->user, 'owner')
        ->digiverse()
        ->create();
});


test('Digiverse Deletion works when user owns digiverse', function () {

    $response = $this->json('DELETE', "/api/v1/digiverses/{$this->digiverse->id}");
    $response->assertStatus(200);
    $this->assertSoftDeleted($this->digiverse);
});

test('Digiverse Archival works when user owns digiverse', function () {

    $start_time = time();
    $response = $this->json('DELETE', "/api/v1/digiverses/{$this->digiverse->id}/archive");
    $response->assertStatus(200);
    $digiverse = Models\Collection::where('id', $this->digiverse->id)->first();
    $this->assertGreaterThanOrEqual($start_time, strtotime($digiverse->archived_at));
});

