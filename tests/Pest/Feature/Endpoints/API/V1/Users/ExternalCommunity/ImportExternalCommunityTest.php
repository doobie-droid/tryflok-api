<?php

use App\Models;

test('import external community works', function () {

    $request = [];
    $response = $this->json('POST', "/api/v1/external-community", $request);
    
});


