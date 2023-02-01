<?php

use App\Models;
use Tests\MockData;
use Illuminate\Support\Facades\Mail;



beforeEach(function () {

    $this->user = Models\User::factory()->create();
    $this->be($this->user);

    $this->digiverse = Models\Collection::factory()
        ->for($this->user, 'owner')
        ->digiverse()
        ->create();

    
});


test("podcast data migrated from rss link: https://anchor.fm/s/1f5c9468/podcast/rss", function () {

    $rssLink = 'https://anchor.fm/s/1f5c9468/podcast/rss';
    stub_request($rssLink, MockData\PodcastMigrate::getPodcastContent());
    $response = $this->json('POST', '/api/v1/contents/podcast-migrate', [
        'rssLink' => $rssLink,
        'digiverse_id' => $this->digiverse->id,
    ]);

    $response->assertStatus(200)->assertJson([
        "message"=>"Podcasts have been added successfully",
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

test("Rss link rejected when podcast is already in a digiverse: https://anchor.fm/s/1f5c9468/podcast/rss", function () {
    $rssLink = 'https://anchor.fm/s/1f5c9468/podcast/rss';
    stub_request($rssLink, MockData\PodcastMigrate::getPodcastContent());
    $initialpostrequest = $this->json('POST', '/api/v1/contents/podcast-migrate', [
        'rssLink' => $rssLink,
        'digiverse_id' => $this->digiverse->id,
    ]);
    $secondpostrequest = $this->json('POST', '/api/v1/contents/podcast-migrate', [
        'rssLink' => $rssLink,
        'digiverse_id' => $this->digiverse->id,
    ]);
    $secondpostrequest->assertStatus(400)->assertJson([
        "message" => "This Digiverse already has a collection of podcasts in it. Create a new digiverse to add Podcast Content.",
    ]);


});
test("Rss link rejected when a different user has added it: https://anchor.fm/s/1f5c9468/podcast/rss", function () {
    $rssLink = 'https://anchor.fm/s/1f5c9468/podcast/rss';
    stub_request($rssLink, MockData\PodcastMigrate::getPodcastContent());
    $initialpostrequest = $this->json('POST', '/api/v1/contents/podcast-migrate', [
        'rssLink' => $rssLink,
        'digiverse_id' => $this->digiverse->id,
    ]);

    $this->digiverse2 = Models\Collection::factory()
        ->for($this->user, 'owner')
        ->digiverse()
        ->create();

    $secondpostrequest = $this->json('POST', '/api/v1/contents/podcast-migrate', [
        'rssLink' => $rssLink,
        'digiverse_id' => $this->digiverse2->id,
    ]);
    $secondpostrequest->assertStatus(400)->assertJson([
        "message" => "This Rss Link has already been added to TryFlok By a different user. If you claim ownership of the podcast, contact USER SUPPORT",
    ]);
});
// test('mail is sent for invalid podcast migration', function () {
//     Mail::fake();

//     $rssLink = 'https://anchor.fm/s/1f5c946odcast/rss';
//     stub_request($rssLink, MockData\PodcastMigrate::getPodcastContent());
//     $response = $this->json('POST', '/api/v1/contents/podcast-migrate', [
//         'rssLink' => $rssLink,
//         'digiverse_id' => $this->digiverse->id,
//     ]);
//     $response->assertStatus(500)->assertJson([
//         "message" => "Oops, an error occurred. Please try again later",
//     ]);
//     Mail::assertSent(YoutubeMigrateMail::class);
// })->skip();