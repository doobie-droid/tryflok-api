<?php

use App\Models;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $this->request = [
        "title" => "Issue Title",
        "description" => "<p>Issue Description </p>"
    ];
    $this->newsletter_content = Models\Content::factory()
        ->for($this->user, 'owner')
        ->newsletter()
        ->create();
});


// test('Creating issues fails when user does not own content', function () {

//     $user_2 = Models\User::factory()->create();
//     $this->be($user_2);
//     $response = $this->json('POST', "/api/v1/contents/{$this->newsletter_content->id}/issues", $this->request);
//     $response->assertStatus(400);
// });

// test('Creating issues fails when content is not a newsletter', function () {

//     $pdf_content = Models\Content::factory()
//         ->for($this->user, 'owner')
//         ->pdf()
//         ->create();

//     $response = $this->json('POST', "/api/v1/contents/{$pdf_content->id}/issues", $this->request);
//     $response->assertStatus(400);
// });

// test('Creating issues works for newsletter content when user owns content', function () {

//     $response = $this->json('POST', "/api/v1/contents/{$this->newsletter_content->id}/issues", $this->request);
//     $response->assertStatus(200);
//     $this->assertDatabaseHas('content_issues', [
//         'id' => $response->getData()->data->issue->id,
//         'content_id' => $this->newsletter_content->id,
//         'title' => "Issue Title",
//         'description' => "<p>Issue Description </p>"
//     ]);
// });

// test('Get issues works for signed in users', function () {

//     $response = $this->json('GET', "/api/v1/contents/{$this->newsletter_content->id}/issues", $this->request);
//     $response->assertStatus(200);
// });

test('Get Single issue works  for signed in users', function () {

    $post_response = $this->json('POST', "/api/v1/contents/{$this->newsletter_content->id}/issues", $this->request);
    $get_response = $this->json('GET', "/api/v1/issues/{$post_response->getData()->data->issue->id}");
    $get_response->assertStatus(200);
});
