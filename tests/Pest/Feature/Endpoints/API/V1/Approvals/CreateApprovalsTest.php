<?php

use App\Models;
use App\Constants;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
});

test('Create  approvals fails if User does not own content or collection', function () {

    // $response = $this->json('POST', '/api/v1/approvals');
});