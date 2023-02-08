<?php

use App\Models;
use Tests\MockData;
use Illuminate\Support\Facades\Mail;
use App\Mail\User\YoutubeMigrateMail;



beforeEach(function () {

    $this->user = Models\User::factory()->create();
    $this->be($this->user);

    $this->digiverse = Models\Collection::factory()
        ->for($this->user, 'owner')
        ->digiverse()
        ->create();

    $this->rssLink = 'https://anchor.fm/s/1f5c9468/podcast/rss';
    $this->request = [
        'rssLink' => $this->rssLink,
        'digiverse_id' => $this->digiverse->id,
    ];
});


test("podcast data migrated from rss link: https://anchor.fm/s/1f5c9468/podcast/rss", function () {

    stub_request($this->rssLink, MockData\PodcastMigrate::getPodcastContent());
    $response = $this->json('POST', '/api/v1/contents/podcast-migrate', $this->request);

    $response->assertStatus(200)->assertJson([
        "message" => "Podcasts have been added successfully",
    ]);

    $contentArray = MockData\PodcastMigrate::getAudioContents();
    $assetArray = MockData\PodcastMigrate::getAudioAssets();
    for ($counter = 0; $counter <= 1; $counter++) {
        $this->assertDatabaseHas('contents', [
            'title' => $contentArray[$counter]["title"],
            'user_id' => $this->user->id,
            'type' => 'audio',
            'is_available' => 1,
            'approved_by_admin' => 1,
            'show_only_in_digiverses' => 1,
        ]);

        $content = Models\Content::where('title', $contentArray[$counter]["title"])->first();

        $this->assertDatabaseHas('collection_content', [
            'collection_id' => $this->digiverse->id,
            'content_id' => $content->id
        ]);

        $this->assertTrue($this->digiverse->contents()->where('contents.id', $content->id)->count() === 1);

        $this->assertDatabaseHas('assets', [
            'url' => $assetArray[$counter]["url"],
            'storage_provider' => $assetArray[$counter]["storage_provider"],
            'storage_provider_id' => $assetArray[$counter]["storage_provider_audio_id"],
            'asset_type' => 'audio',
            'mime_type' => 'audio/mpeg',
        ]);

        $this->assertDatabaseHas('assets', [
            'url' => $assetArray[$counter]["image_link"],
            'storage_provider' => $assetArray[$counter]["storage_provider"],
            'storage_provider_id' =>
            $assetArray[$counter]["storage_provider_image_id"],
            'asset_type' => 'image',
            'mime_type' => 'image/jpeg',
        ]);

        $this->assertDatabaseHas('assetables', [
            'assetable_type' => 'content',
            'assetable_id' => $content->id,
            'asset_id' => $content->assets()->first()->id,
            'purpose' => 'content-asset',
        ]);

        $this->assertDatabaseHas('prices', [
            'priceable_type' => 'content',
            'priceable_id' => $content->id,
            'interval' => 'one-off',
            'interval_amount' => 1,
            'currency' => 'USD',
        ]);
        $this->assertTrue($content->prices()->count() === 1);

        $this->assertDatabaseHas('benefactors', [
            'benefactable_type' => 'content',
            'benefactable_id' => $content->id,
            'user_id' => $this->user->id,
            'share' => 100,
        ]);
        $this->assertTrue($content->benefactors()->count() === 1);
    }
});

test("Invalid rss link gets an error response: https://anchor.fm/s/1f5c9468/podc/rss", function () {
    $response = $this->json('POST', '/api/v1/contents/podcast-migrate', [
        'rssLink' => "https://anchor.fm/s/1f5c9468/podc/rss",
        'digiverse_id' => $this->digiverse->id
    ]);
    $response->assertStatus(500);
});

test("Rss link rejected when podcast is already in a digiverse: https://anchor.fm/s/1f5c9468/podcast/rss", function () {
    stub_request($this->rssLink, MockData\PodcastMigrate::getPodcastContent());
    $initialpostrequest = $this->json('POST', '/api/v1/contents/podcast-migrate', $this->request);
    $secondpostrequest = $this->json('POST', '/api/v1/contents/podcast-migrate', $this->request);
    $secondpostrequest->assertStatus(400);
});

test("Rss link rejected when a different user has added it: https://anchor.fm/s/1f5c9468/podcast/rss", function () {
    stub_request($this->rssLink, MockData\PodcastMigrate::getPodcastContent());
    $initialpostrequest = $this->json('POST', '/api/v1/contents/podcast-migrate', $this->request);

    $this->digiverse2 = Models\Collection::factory()
        ->for($this->user, 'owner')
        ->digiverse()
        ->create();

    $secondpostrequest = $this->json('POST', '/api/v1/contents/podcast-migrate', [
        'rssLink' => $this->rssLink,
        'digiverse_id' => $this->digiverse2->id,
    ]);

    $secondpostrequest->assertStatus(400);

});

test('mail is sent when podcast audio is missing for an episode', function () {
    Mail::fake();

    $rssLink = 'https://anchor.fm/s/1f5c9468/podcast/rss';;
    stub_request($this->rssLink, MockData\PodcastMigrate::getPodcastContentWithInvalidAudio());
    $response = $this->json('POST', '/api/v1/contents/podcast-migrate', $this->request);
    $response->assertStatus(200);
    $this->assertDatabaseMissing('contents', [
        'user_id' => $this->user->id,
        'title' => 'Podcast without audio',
        'description' => 'This podcast has no audio file',
    ]);

    Mail::assertSent(YoutubeMigrateMail::class);
});

test('mail is sent when podcast title is missing for an episode', function () {
    Mail::fake();
    stub_request($this->rssLink, MockData\PodcastMigrate::getPodcastContentWithInvalidTitle());
    $response = $this->json('POST', '/api/v1/contents/podcast-migrate', $this->request);
    $response->assertStatus(200);
    $this->assertDatabaseMissing('contents', [
        'user_id' => $this->user->id,
        'description' => 'This podcast has no title',
    ]);
    Mail::assertSent(YoutubeMigrateMail::class);
});
