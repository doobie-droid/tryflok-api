<?php

use App\Models;
use App\Jobs\Content\NotifyFollower as NotifyFollowerJob;

test('Mark all Notifications as Read works', function () {
    $this->user = Models\User::factory()->create();
    $this->content_creator = Models\User::factory()->create();
    $this->be($this->user);

    //Create Content and then notify user
    $this->content = Models\Content::factory()->create();
    $this->content->benefactors()->create([
        'user_id' => $this->content_creator->id,
        'share' => 100,
    ]);

    NotifyFollowerJob::dispatch([
        'message' => 'New Content has been created',
        'notificable_type' => 'content',
        'notificable_id' => $this->content->id,
        'follower' => $this->user,
        'notifier' => $this->content_creator,
    ]);

    $this->assertDatabaseHas('notifications', [
        'notifier_id' => $this->content_creator->id,
        'message' => 'New Content has been created',
        'notificable_type' => 'content',
        'notificable_id' => $this->content->id,
    ]);

    //assert that unread notifications exist
    $notifications = $this->user->notifications()->where('viewed', 0)->get();
    $this->assertTrue(! $notifications->isEmpty());

    $response = $this->json("PATCH", "/api/v1/account/notifications");
    $response->assertStatus(200)->assertJson([
        "message" => "Notifications have been successfully marked as read",
        
    ]);

    $notifications = $this->user->notifications()->where('viewed', 0)->get();
    $this->assertTrue($notifications->isEmpty());
    


});
