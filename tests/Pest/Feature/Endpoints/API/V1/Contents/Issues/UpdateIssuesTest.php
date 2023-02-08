<?php

use App\Models;

beforeEach(function () {
    $this->user = Models\User::factory()->create();
    $this->be($this->user);
    $request = [
        "title" => "Issue Title",
        "description" => "<p>Issue Description </p>"
    ];
    $this->newsletter_content = Models\Content::factory()
        ->for($this->user, 'owner')
        ->newsletter()
        ->create();
    $this->pdf_content = Models\Content::factory()
        ->for($this->user, 'owner')
        ->pdf()
        ->create();
    $response = $this->json('POST', "/api/v1/contents/{$this->newsletter_content->id}/issues", $request);
    $this->newsletter_issue_id = $response->getData()->data->issue->id;
});

test('Updating issues fails when user does not own content', function () {

    $user_2 = Models\User::factory()->create();
    $this->be($user_2);
    $request = [
        "issue_id" => $this->newsletter_issue_id,
        "title" => "Issue Updated Title",
        "description" => "<p>Issue Updated Description </p>"
    ];
    $response = $this->json('PUT', "/api/v1/contents/{$this->newsletter_content->id}/issues", $request);
    $response->assertStatus(400);
});

test('Updating issues fails when content is not a newsletter', function () {

    $request = [
        "issue_id" => $this->newsletter_issue_id,
        "title" => "Issue Updated Title",
        "description" => "<p>Issue Updated Description </p>"
    ];
    $response = $this->json('PUT', "/api/v1/contents/{$this->pdf_content->id}/issues", $request);
    $response->assertStatus(400);
});

test('Updating issues works for newsletters when user owns content', function () {

    $request = [
        "issue_id" => $this->newsletter_issue_id,
        "title" => "Issue Updated Title",
        "description" => "<p>Issue Updated Description </p>"
    ];
    $response = $this->json('PUT', "/api/v1/contents/{$this->newsletter_content->id}/issues", $request);
    $response->assertStatus(200);
    $this->assertDatabaseMissing('content_issues', [
        'id' => $this->newsletter_issue_id,
        'content_id' => $this->newsletter_content->id,
        'title' => "Issue Title",
        'description' => "<p>Issue Description </p>"
    ]);
    $this->assertDatabaseHas('content_issues', [
        'id' => $this->newsletter_issue_id,
        'content_id' => $this->newsletter_content->id,
        'title' => "Issue Updated Title",
        'description' => "<p>Issue Updated Description </p>"
    ]);
});
