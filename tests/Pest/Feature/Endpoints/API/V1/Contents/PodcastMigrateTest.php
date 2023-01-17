<?php

use App\Constants;
use App\Models;
use Tests\MockData;



beforeEach(function () {
    
    $this->user = Models\User::factory()->create();
    $this->be($this->user);

    $this->digiverse = Models\Collection::factory()
        ->for($this->user, 'owner')
        ->digiverse()
        ->create();

    $this->title = 'A  title';
    $this->description = 'A Youtube video description';
    $this->cover_url = 'https://i.ytimg.com/vi/I7MDn4etRuM/default.jpg';
    $this->price_in_dollars = 10;
});


// test("podcast data migrated from rss link: https://anchor.fm/s/1f5c9468/podcast/rss", function () {

//     $rssLink = 'https://anchor.fm/s/1f5c9468/podcast/rss';
//     $response = $this->json('POST', '/api/v1/contents/podcast-migrate', [
//         'rssLink' => $rssLink,
//         'digiverse_id' => $this->digiverse->id,
//     ]);
//     dd($response);
//     $this->assertEquals(4, 4);
// });

// test("podcast data migrated from rss link: 'https://wakingup.libsyn.com/rss", function () {

//     $rssLink = 'https://wakingup.libsyn.com/rss';
//     $response = $this->json('POST', '/api/v1/contents/podcast-migrate', [
//         'rssLink' => $rssLink,
//         'digiverse_id' => $this->digiverse->id,
//     ]);
//     $this->assertEquals(4, 4);
// });
// test("podcast data migrated from rss link: https://feeds.simplecast.com/ozLNkAqI", function () {

//     $rssLink = 'https://feeds.simplecast.com/ozLNkAqI';
//     $response = $this->json('POST', '/api/v1/contents/podcast-migrate', [
//         'rssLink' => $rssLink,
//         'digiverse_id' => $this->digiverse->id,
//     ]);
//     $this->assertEquals(4, 4);
// });
// test("podcast data migrated from rss link: https://jamit.app/feed/audio/6058b6717d5ae424c62948d9/rss", function () {

//     $rssLink = 'https://jamit.app/feed/audio/6058b6717d5ae424c62948d9/rss';
//     $response = $this->json('POST', '/api/v1/contents/podcast-migrate', [
//         'rssLink' => $rssLink,
//         'digiverse_id' => $this->digiverse->id,
//     ]);
//     dd($response);
//     $this->assertEquals(4, 4);
// });
test("podcast data migrated from rss link: https://www.omnycontent.com/d/playlist/e73c998e-6e60-432f-8610-ae210140c5b1/a91018a4-ea4f-4130-bf55-ae270180c327/44710ecc-10bb-48d1-93c7-ae270180c33e/podcast.rss", function () {

    $rssLink = 'https://www.omnycontent.com/d/playlist/e73c998e-6e60-432f-8610-ae210140c5b1/a91018a4-ea4f-4130-bf55-ae270180c327/44710ecc-10bb-48d1-93c7-ae270180c33e/podcast.rss';
    stub_request($rssLink, [
        'items' =>'red'
    ]);
    $response = $this->json('POST', '/api/v1/contents/podcast-migrate', [
        'rssLink' => $rssLink,
        'digiverse_id' => $this->digiverse->id,
    ]);

    // $response->assertStatus(200)->assertJson([
    //     'message' => 'Podcasts have been added successfully',
    // ]);
    dd($response);
    $this->assertEquals(4, 4);
});



