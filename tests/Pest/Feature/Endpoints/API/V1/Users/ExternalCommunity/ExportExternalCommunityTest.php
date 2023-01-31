<?php

use App\Models;
use Illuminate\Support\Facades\Mail;
use App\Mail\User\ExportExternalCommunityMail;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
});

test('export external community works', function () {
    Mail::fake();

    $response = $this->json('GET', "/api/v1/external-community/exports",);

    $response->assertStatus(200);

    Mail::assertSent(ExportExternalCommunityMail::class);
});
