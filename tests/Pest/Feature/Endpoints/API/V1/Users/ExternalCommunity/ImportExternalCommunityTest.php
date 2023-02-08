<?php

use App\Models;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

beforeEach(function () {

    $this->user = Models\User::factory()->create();
    $this->be($this->user);
});

test('import external community works', function () {

    //get the csv file
    $path = base_path("tests/MockData/external_community.csv");
    $original_name = 'external_community.csv';
    $mime_type = "text/csv";
    $csv_file = new UploadedFile($path, $original_name, $mime_type, null,  true);

    //convert the csv to an array
    $csv = file_get_contents($csv_file);
    $csv_to_array = array_map("str_getcsv", explode("\n", $csv));


    // pass the original csv into the form
    $request = [
        'file' => $csv_file
    ];

    $response = $this->json('POST', "/api/v1/external-community", $request);

    $response->assertStatus(200);

    //check that the contents of the csv are in the database
    for ($counter = 1; $counter < count($csv_to_array) - 1; $counter++) {
        $this->assertDatabaseHas('external_communities', [
            "user_id" => $this->user->id,
            "email" => $csv_to_array[$counter][0],
            "name" => $csv_to_array[$counter][1],
        ]);
    }
});
