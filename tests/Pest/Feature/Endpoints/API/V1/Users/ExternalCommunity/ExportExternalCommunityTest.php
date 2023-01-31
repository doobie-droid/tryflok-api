<?php

use App\Models;

test('export external community works', function () {

    $request = [];
    
    $response = $this->json('GET', "/api/v1/external-community/exports", $request);
});
