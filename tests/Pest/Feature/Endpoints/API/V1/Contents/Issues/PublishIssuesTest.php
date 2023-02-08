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


test('Issues are published when user owns content', function () {

    $request = [
        "issue_id" => $this->newsletter_issue_id
    ];
    $response = $this->json('PATCH', "/api/v1/contents/{$this->newsletter_content->id}/issues", $request);
    $response->assertStatus(200);
    $this->assertDatabaseHas('content_issues', [
        'id' => $this->newsletter_issue_id,
        'content_id' => $this->newsletter_content->id,
        'is_available'=>1,
        "title" => "Issue Title",
        "description" => "<p>Issue Description </p>"
    ]);

});
