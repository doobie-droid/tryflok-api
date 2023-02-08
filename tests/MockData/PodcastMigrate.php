<?php

namespace Tests\MockData;

class PodcastMigrate
{
    public static function getAudioAssets(): array
    {
        return [
            0 => [
                'url' => 'https://anchor.fm/tech.mp3',
                'storage_provider_audio_id' => "ccd918de-8d2f-41b2-9cdd-4aa5c4d456c0",
                'storage_provider' => "Anchor Podcasts",
                'image_link' =>'https://podcast_image.jpg',
                'storage_provider_image_id' => "dee19fb6-ed9b-42d2-90ca-ee00b3e42972"
            ],
            1 => [
                'url' => 'https://anchor.fm/freedom.mp3',
                'storage_provider_audio_id' => "dee19fb6-ed9b-42d2-90ca-ee00b3e42972",
                'storage_provider' => "Anchor Podcasts",
                'image_link' =>'https://podcast_image.jpg',
                'storage_provider_image_id' => "dee19fb6-ed9b-42d2-90ca-ee00b3e42972"
            ]

        ];
    }
    public static function getAudioContents(): array
    {
        return [
            0 => [
                'title' => 'What to do about Tech monopolies',
                'description' => 'On this episode we discuss the Global Technology behemoths under the following themes'
            ],
            1 => [
                'title' => 'The climate of freedom',
                'description' => 'On this episode we discuss the freedom of speech'
            ]

        ];
    }
    public static function getPodcastContentWithInvalidAudio(): array
    {
        $content_with_invalid_audio =  [
            0 => [
                'title' => ['@cdata' => 'Podcast without audio'],
                'description' => ['@cdata' => 'This podcast has no audio file'],
                'guid' => ['@value' => 'dee19fb6-ed9b-42d2-90ca-ee00b3e42972'],
                'pubDate' => 'Sat, 05 Sep 2020 05:21:36 GMT',
                // 'enclosure' => ['@attributes' => ['url' => 'valid_audio_link'],],
            ]
        ];
        $old_data_array = self::getPodcastContent();
        array_unshift($old_data_array["rss"]["channel"]["item"], $content_with_invalid_audio[0]);
        return $old_data_array;
    }
    public static function getPodcastContentWithInvalidTitle(): array
    {
        $content_with_invalid_title =  [
            0 => [
                // 'title' => ['@cdata' => 'Podcast without title'],
                'description' => ['@cdata' => 'This podcast has no title'],
                'guid' => ['@value' => 'dee19fb6-ed9b-42d2-90ca-ee00b3e42972'],
                'pubDate' => 'Sat, 05 Sep 2020 05:21:36 GMT',
                'enclosure' => ['@attributes' => ['url' => 'valid_audio_link'],],
            ]
        ];
        $old_data_array = self::getPodcastContent();
        array_unshift($old_data_array["rss"]["channel"]["item"], $content_with_invalid_title[0]);
        return $old_data_array;
    }
    public static function getUpdatedPodcastContent(): array
    {
        $new_content =  [
            0 => [
                'title' => ['@cdata' => 'new_content_0'],
                'description' => ['@cdata' => 'new_content_description_0',],
                'guid' => ['@value' => 'storage_provider_id_0',],
                'pubDate' => 'Sun, 06 Dec 2021 14:33:08 GMT',
                'enclosure' => ['@attributes' => ['url' => 'new_content_audio_link_0'],],
                'itunes:summary' => 'new_content_description_0'
            ],
            1 => [
                'title' => ['@cdata' => 'new_content_1',],
                'description' => ['@cdata' => 'new_content_description_1'],
                'guid' => ['@value' => 'storage_provider_id_1'],
                'pubDate' => 'Sat, 05 Sep 2021 05:21:36 GMT',
                'enclosure' => ['@attributes' => ['url' => 'new_content_audio_link_1']],
                'itunes:image' => ['@attributes' => ['href' => 'new_content_cover_image_1']]
            ],
        ];
        $old_data_array = self::getPodcastContent();
        array_unshift($old_data_array["rss"]["channel"]["item"], $new_content[1]);
        array_unshift($old_data_array["rss"]["channel"]["item"], $new_content[0]);
        $old_data_array["rss"]["channel"]["image"]["url"] = "new_image_link";
        return $old_data_array;
    }
    public static function getPodcastContent(): array
    {
        return [
            'rss' => [
                'channel' => [
                    'title' => ['@cdata' => 'Thought Experiments'],
                    'description' => ['@cdata' => 'podcast collection description'],
                    'link' => 'https://anchor.fm/thought-experiments',
                    'image' => ['url' => 'https://podcast_image.jpg',],
                    'generator' => 'Anchor Podcasts',
                    'item' => [
                        0 => [
                            'title' => ['@cdata' => 'The climate of freedom'],
                            'description' => ['@cdata' => 'On this episode we discuss the freedom of speech'],
                            'guid' => ['@value' => 'dee19fb6-ed9b-42d2-90ca-ee00b3e42972'],
                            'pubDate' => 'Sat, 05 Sep 2020 05:21:36 GMT',
                            'enclosure' => ['@attributes' => ['url' => 'https://anchor.fm/freedom.mp3']],
                        ],
                        1 => [
                            'title' => ['@cdata' => 'What to do about Tech monopolies'],
                            'description' => ['@cdata' => 'On this episode we discuss the Global Technology behemoths under the following themes'],
                            'guid' => ['@value' => 'ccd918de-8d2f-41b2-9cdd-4aa5c4d456c0'],
                            'pubDate' => 'Sun, 09 Aug 2020 11:14:45 GMT',
                            'enclosure' => ['@attributes' => ['url' => 'https://anchor.fm/tech.mp3']]
                        ],
                    ],
                ],
            ],
        ];
    }
}
