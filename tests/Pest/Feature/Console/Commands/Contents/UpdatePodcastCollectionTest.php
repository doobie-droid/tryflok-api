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

    $rssLink = 'https://anchor.fm/s/1f5c9468/podcast/rss';
    stub_request($rssLink, MockData\PodcastMigrate::getPodcastContent());
    $response = $this->json('POST', '/api/v1/contents/podcast-migrate', [
        'rssLink' => $rssLink,
        'digiverse_id' => $this->digiverse->id,
    ]);

    $response->assertStatus(200)->assertJson([
        "message" => "Podcasts have been added successfully",
    ]);
});

test('podcast updates are made hourly', function () {
    Mail::fake();
    $rssLink = 'https://anchor.fm/s/1f5c9468/podcast/rss';
    stub_request($rssLink, MockData\PodcastMigrate::getUpdatedPodcastContent());
    $this->artisan('flok:migrate-new-podcast-audio')->assertSuccessful();
    for ($counter = 0; $counter <= 1; $counter++) {
        $this->assertDatabaseHas('contents', [
            'title' => "new_content_{$counter}",
            'user_id' => $this->user->id,
            'type' => 'audio',
            'is_available' => 1,
            'approved_by_admin' => 1,
            'show_only_in_digiverses' => 1,
        ]);

        $content = Models\Content::where('title', "new_content_{$counter}")->first();

        $this->assertDatabaseHas('collection_content', [
            'collection_id' => $this->digiverse->id,
            'content_id' => $content->id
        ]);

        $this->assertTrue($this->digiverse->contents()->where('contents.id', $content->id)->count() === 1);

        $this->assertDatabaseHas('assets', [
            'url' => "new_content_audio_link_{$counter}",
            'storage_provider_id' => "storage_provider_id_{$counter}",
            'asset_type' => 'audio',
            'mime_type' => 'audio/mpeg',
        ]);
        //code to check that the most recent podcast image url has been uploaded
        $this->assertDatabaseHas('assets', [
            'url' => "new_image_link",
            'asset_type' => 'image',
            'mime_type' => 'image/jpeg',
        ]);
        $content = Models\Content::where('title', "new_content_{$counter}")->first();
        $this->assertDatabaseHas('podcasts', [
            'digiverse_id' => $this->digiverse->id,
            'rss_link'=>$rssLink,
            'number_of_episodes'=>4,
            'most_recent_episode_date'=>strtotime('Sun, 06 Dec 2021 14:33:08 GMT')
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
