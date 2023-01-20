<?php

namespace Tests\MockData;

class podcastMigrate
{
    public static function getAudioAssets(): array
    {
        return array(
            0 => array(
                'url'
                =>
                "https://anchor.fm/s/1f5c9468/podcast/play/17777994/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-7-9%2F96924678-44100-2-357b7140db317.mp3",
                'storage_provider_audio_id' => "ccd918de-8d2f-41b2-9cdd-4aa5c4d456c0",
                'storage_provider' => "Anchor Podcasts",
                'image_link' =>
                "https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg",
                'storage_provider_image_id' => "5c15353f-f356-41e8-83c9-6cf25dcb625f"
            ),
            1 => array(
                'url'
                =>
                "https://anchor.fm/s/1f5c9468/podcast/play/19105431/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-8-5%2F104560517-44100-2-a46f4ab00f637.mp3",
                'storage_provider_audio_id' => "dee19fb6-ed9b-42d2-90ca-ee00b3e42972",
                'storage_provider' => "Anchor Podcasts",
                'image_link' =>
                "https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg",
                'storage_provider_image_id' => "5c15353f-f356-41e8-83c9-6cf25dcb625f"
            )

        );
    }
    public static function getAudioContents(): array
    {
        return array(
            0 => array(
                'title' => "Giants of innovation or killers of competition: What to do about Tech monopolies",
                'description' => "On this episode we discuss the Global Technology behemoths under the following themes: •How monopolies operate •How to disrupt monopolies •Can breaking them up work? We also take contributions on the best approaches to deal with the emerging tech monopolies."
            ),
            1 => array(
                'title' => "The climate of freedom: blasphemy and the morality of avenging God",
                'description' => "On this episode we discuss the freedom of speech or lack thereof in Nigeria and other conservative countries under the following themes: •The origin of Blasphemy laws •Why free speech -especially if divisive- needs to be protected •How to balance the morals and sensitivity of believers with the rights of individuals to expression We also take contributions on the best approaches to balance these issues."
            )

        );
    }
    public static function getUpdatedPodcastContent(): array
    {
        $new_content =  array(
            0 =>
            array(
                'title' =>
                array(
                    '@cdata' => 'new_content_0',
                ),
                'description' =>
                array(
                    '@cdata' => 'new_content_description_0',
                ),
                'link' => 'https://anchor.fm/thought-experiments/episodes/2020-on-dreams-and-revolution-deferred-enebj3',
                'guid' =>
                array(
                    '@value' => 'storage_provider_id_0',
                    '@attributes' =>
                    array(
                        'isPermaLink' => 'false',
                    ),
                ),
                'dc:creator' =>
                array(
                    '@cdata' => 'David Ejim',
                ),
                'pubDate' => 'Sun, 06 Dec 2021 14:33:08 GMT',
                'enclosure' =>
                array(
                    '@value' => '',
                    '@attributes' =>
                    array(
                        'url' => 'new_content_audio_link_0',
                        'length' => '35701009',
                        'type' => 'audio/mpeg',
                    ),
                ),
                'itunes:summary' => 'new_content_description_0',
                'itunes:explicit' => 'No',
                'itunes:duration' => '00:37:11',
                'itunes:image' =>
                array(
                    '@value' => '',
                    '@attributes' =>
                    array(
                        'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                    ),
                ),
                'itunes:season' => '1',
                'itunes:episode' => '15',
                'itunes:episodeType' => 'full',
            ),
            1 =>
            array(
                'title' =>
                array(
                    '@cdata' => 'new_content_1',
                ),
                'description' =>
                array(
                    '@cdata' => 'new_content_description_1',
                ),
                'link' => 'https://anchor.fm/thought-experiments/episodes/The-climate-of-freedom-blasphemy-and-the-morality-of-avenging-God-ej5i6n',
                'guid' =>
                array(
                    '@value' => 'storage_provider_id_1',
                    '@attributes' =>
                    array(
                        'isPermaLink' => 'false',
                    ),
                ),
                'dc:creator' =>
                array(
                    '@cdata' => 'David Ejim',
                ),
                'pubDate' => 'Sat, 05 Sep 2021 05:21:36 GMT',
                'enclosure' =>
                array(
                    '@value' => '',
                    '@attributes' =>
                    array(
                        'url' => 'new_content_audio_link_1',
                        'length' => '48654798',
                        'type' => 'audio/mpeg',
                    ),
                ),
                'itunes:summary' => 'new_content_description_1',
                'itunes:explicit' => 'No',
                'itunes:duration' => '00:50:40',
                'itunes:image' =>
                array(
                    '@value' => '',
                    '@attributes' =>
                    array(
                        'href' => 'new_content_cover_image_1',
                    ),
                ),
                'itunes:season' => '1',
                'itunes:episode' => '14',
                'itunes:episodeType' => 'full',
            ),
        );
        $old_data_array = self::getPodcastContent();
        array_unshift($old_data_array["rss"]["channel"]["item"], $new_content[1]);
        array_unshift($old_data_array["rss"]["channel"]["item"], $new_content[0]);
        $old_data_array["rss"]["channel"]["image"]["url"] = "new_image_link";
        return $old_data_array;
    }
    public static function getPodcastContent(): array
    {
        return array(
            'rss' =>
            array(
                'channel' =>
                array(
                    'title' =>
                    array(
                        '@cdata' => 'Thought Experiments',
                    ),
                    'description' =>
                    array(
                        '@cdata' => 'Join David Ejim as he shares tips, ideas and hot takes on various issues with friends and the rising African intelligentsia live every Saturday @10am GMT on Discord. The live show is published as a podcast Sunday’s @12pm GMT on all major podcast platforms. 

Creative input from: Elikplim Katahena
Produced by: Romeo Koduah
Media team: Aaron Selassie, Taofeeq Sarayi & Joel Nwokocha',
                    ),
                    'link' => 'https://anchor.fm/thought-experiments',
                    'image' =>
                    array(
                        'url' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                        'title' => 'Thought Experiments',
                        'link' => 'https://anchor.fm/thought-experiments',
                    ),
                    'generator' => 'Anchor Podcasts',
                    'lastBuildDate' => 'Mon, 16 Jan 2023 15:57:55 GMT',
                    'atom:link' =>
                    array(
                        0 =>
                        array(
                            '@value' => '',
                            '@attributes' =>
                            array(
                                'href' => 'https://anchor.fm/s/1f5c9468/podcast/rss',
                                'rel' => 'self',
                                'type' => 'application/rss+xml',
                            ),
                        ),
                        1 =>
                        array(
                            '@value' => '',
                            '@attributes' =>
                            array(
                                'rel' => 'hub',
                                'href' => 'https://pubsubhubbub.appspot.com/',
                            ),
                        ),
                    ),
                    'author' =>
                    array(
                        '@cdata' => 'David Ejim',
                    ),
                    'copyright' =>
                    array(
                        '@cdata' => '903600',
                    ),
                    'language' =>
                    array(
                        '@cdata' => 'en',
                    ),
                    'itunes:author' => 'David Ejim',
                    'itunes:summary' => 'Join David Ejim as he shares tips, ideas and hot takes on various issues with friends and the rising African intelligentsia live every Saturday @10am GMT on Discord. The live show is published as a podcast Sunday’s @12pm GMT on all major podcast platforms. 

Creative input from: Elikplim Katahena
Produced by: Romeo Koduah
Media team: Aaron Selassie, Taofeeq Sarayi & Joel Nwokocha',
                    'itunes:type' => 'episodic',
                    'itunes:owner' =>
                    array(
                        'itunes:name' => 'David Ejim',
                        'itunes:email' => 'dvdejim@gmail.com',
                    ),
                    'itunes:explicit' => 'No',
                    'itunes:category' =>
                    array(
                        '@value' => '',
                        '@attributes' =>
                        array(
                            'text' => 'Society & Culture',
                        ),
                    ),
                    'itunes:image' =>
                    array(
                        '@value' => '',
                        '@attributes' =>
                        array(
                            'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                        ),
                    ),
                    'item' =>
                    array(
                        0 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => '2020: on dreams and revolution deferred',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this last episode of season one, we discuss the wild year that 2020 has been under the following themes:
•a tradition of oppression 
•#EndSARS
•Revolt is not futile
•Safeguarding the gains

Thanks for riding with us this season. 🤗❤️
Join our discord: https://discord.gg/gXVBEGu
Follow us on Twitter: https://twitter.com/thought_exp?s=21',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/2020-on-dreams-and-revolution-deferred-enebj3',
                            'guid' =>
                            array(
                                '@value' => '5c15353f-f356-41e8-83c9-6cf25dcb625f',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sun, 06 Dec 2020 14:33:08 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/23587875/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-11-6%2F135315733-44100-2-5f0ab035443df.mp3',
                                    'length' => '35701009',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this last episode of season one, we discuss the wild year that 2020 has been under the following themes:
•a tradition of oppression 
•#EndSARS
•Revolt is not futile
•Safeguarding the gains

Thanks for riding with us this season. 🤗❤️
Join our discord: https://discord.gg/gXVBEGu
Follow us on Twitter: https://twitter.com/thought_exp?s=21',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:37:11',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '15',
                            'itunes:episodeType' => 'full',
                        ),
                        1 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'The climate of freedom: blasphemy and the morality of avenging God',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss the freedom of speech or lack thereof in Nigeria and other conservative countries under the following themes:
•The origin of Blasphemy laws
•Why free speech -especially if divisive- needs to be protected
•How to balance the morals and sensitivity of believers with the rights of individuals to expression 

We also take contributions on the best approaches to balance these issues.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/The-climate-of-freedom-blasphemy-and-the-morality-of-avenging-God-ej5i6n',
                            'guid' =>
                            array(
                                '@value' => 'dee19fb6-ed9b-42d2-90ca-ee00b3e42972',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sat, 05 Sep 2020 05:21:36 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/19105431/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-8-5%2F104560517-44100-2-a46f4ab00f637.mp3',
                                    'length' => '48654798',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss the freedom of speech or lack thereof in Nigeria and other conservative countries under the following themes:
•The origin of Blasphemy laws
•Why free speech -especially if divisive- needs to be protected
•How to balance the morals and sensitivity of believers with the rights of individuals to expression 

We also take contributions on the best approaches to balance these issues.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:50:40',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '14',
                            'itunes:episodeType' => 'full',
                        ),
                        2 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'Giants of innovation or killers of competition: What to do about Tech monopolies',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss the Global Technology behemoths under the following themes:
•How monopolies operate
•How to disrupt monopolies
•Can breaking them up work?

We also take contributions on the best approaches to deal with the emerging tech monopolies.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/Giants-of-innovation-or-killers-of-competition-What-to-do-about-Tech-monopolies-eht1sa',
                            'guid' =>
                            array(
                                '@value' => 'ccd918de-8d2f-41b2-9cdd-4aa5c4d456c0',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sun, 09 Aug 2020 11:14:45 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/17777994/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-7-9%2F96924678-44100-2-357b7140db317.mp3',
                                    'length' => '49825734',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss the Global Technology behemoths under the following themes:
•How monopolies operate
•How to disrupt monopolies
•Can breaking them up work?

We also take contributions on the best approaches to deal with the emerging tech monopolies.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:51:54',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '13',
                            'itunes:episodeType' => 'full',
                        ),
                        3 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'The African Start up scene: good deals and fads',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss the African Startup scene under the following themes:
•Growth trajectory 
•Currently dominant categories 
•Untapped opportunities

We also take contributions on the best investment opportunities in the African market for individuals and Venture capitalists in the Nigerian market.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/The-African-Start-up-scene-good-deals-and-fads-ehj0fp',
                            'guid' =>
                            array(
                                '@value' => 'a1960463-1492-4d7d-89f9-8b5cbe04856f',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sun, 02 Aug 2020 15:50:46 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/17448889/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-7-2%2F95110408-44100-2-7d84a07b3a2d6.mp3',
                                    'length' => '44639088',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss the African Startup scene under the following themes:
•Growth trajectory 
•Currently dominant categories 
•Untapped opportunities

We also take contributions on the best investment opportunities in the African market for individuals and Venture capitalists in the Nigerian market.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:46:29',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '12',
                            'itunes:episodeType' => 'full',
                        ),
                        4 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'Season One Trailer',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'Join this community for intellectually stimulating discourse every Weekend.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/Season-One-Trailer-ehj08v',
                            'guid' =>
                            array(
                                '@value' => '39a882ab-f06c-489e-9efa-8bda9f6228c1',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sun, 02 Aug 2020 15:46:00 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/17448671/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-7-2%2F95109566-48000-2-0d971778e22fe.mp3',
                                    'length' => '2065992',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'Join this community for intellectually stimulating discourse every Weekend.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:02:09',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episodeType' => 'trailer',
                        ),
                        5 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'Cancel culture, Jungle justice by another name',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss the rise of cancel culture and proffer practical steps to fix its most toxic aspects.
Finally, we take contributions from listeners on our Discord platform.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/Cancel-culture--Jungle-justice-by-another-name-eh70dq',
                            'guid' =>
                            array(
                                '@value' => 'e377e097-9257-4c60-a388-2686b7e18ebc',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Fri, 24 Jul 2020 23:23:11 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/17055610/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-6-24%2F92836341-44100-2-ab2015c929462.mp3',
                                    'length' => '41993223',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss the rise of cancel culture and proffer practical steps to fix its most toxic aspects.
Finally, we take contributions from listeners on our Discord platform.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:43:44',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '11',
                            'itunes:episodeType' => 'full',
                        ),
                        6 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => '20% of the population, 100% powerless: revolutionary ideas for Africa’s youth to rise',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss ideas for an ascendant African youth and practical steps to fix the wealth and power asymetry of this demographic.

Finally, we take contributions from listeners on our Discord platform.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/20-of-the-population--100-powerless-revolutionary-ideas-for-Africas-youth-to-rise-egk6m5',
                            'guid' =>
                            array(
                                '@value' => '5c1eb4ed-39cf-475c-af61-afe84fa7c939',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sat, 11 Jul 2020 23:09:04 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/16439429/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-6-11%2F89386954-48000-2-0b0df5aae82b1.mp3',
                                    'length' => '44209608',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss ideas for an ascendant African youth and practical steps to fix the wealth and power asymetry of this demographic.

Finally, we take contributions from listeners on our Discord platform.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:46:03',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '10',
                            'itunes:episodeType' => 'full',
                        ),
                        7 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'Does Religion stifle progress?',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss religion and it’s role in holding society’s structures accountable.

We look at superstition, culture and the compromising consequence proximity with power often has on religions. Finally, we take contributions from listeners on our Discord platform.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/Does-Religion-stifle-progress-eg4bdl',
                            'guid' =>
                            array(
                                '@value' => '5beb64a0-b0d9-475e-9560-a547bfc64bca',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Tue, 30 Jun 2020 10:02:52 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/15919989/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-5-30%2F86490876-44100-2-a7d3c5210abd4.mp3',
                                    'length' => '53100852',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss religion and it’s role in holding society’s structures accountable.

We look at superstition, culture and the compromising consequence proximity with power often has on religions. Finally, we take contributions from listeners on our Discord platform.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:55:18',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '9',
                            'itunes:episodeType' => 'full',
                        ),
                        8 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'Is failing to use your platform for progressive activism the advocacy of oppression?',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss the privileged and their responsibility to make society better. 
We look at the affirmative and negative sides of the question; Is failing to use your platform for progressive activism the advocacy of oppression?

We also take questions from listeners on our Discord platform.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/Is-failing-to-use-your-platform-for-progressive-activism-the-advocacy-of-oppression-efnj92',
                            'guid' =>
                            array(
                                '@value' => '397b81ee-672c-4795-a47e-164654741221',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sun, 21 Jun 2020 14:46:14 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/15502050/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-5-21%2F84131678-44100-2-f59693bf92c06.mp3',
                                    'length' => '39239004',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss the privileged and their responsibility to make society better. 
We look at the affirmative and negative sides of the question; Is failing to use your platform for progressive activism the advocacy of oppression?

We also take questions from listeners on our Discord platform.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:54:29',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '8',
                            'itunes:episodeType' => 'full',
                        ),
                        9 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'Fraud, weed and the moral limits of vices',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss fraud and illegal drugs under the following themes:
•class and racial dynamics of vice labelling 
•liberal media complicity in the otherising propaganda
•Capitalism hinders progressive reforms

We also take questions from listeners on drug legalisation and validity of entrapment in drug arrests.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/Fraud--weed-and-the-moral-limits-of-vices-efdbhj',
                            'guid' =>
                            array(
                                '@value' => 'ceae533a-ae7c-4332-b57b-1bf314f70660',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sun, 14 Jun 2020 12:00:10 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/15166451/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-5-14%2F82151129-48000-2-c87219108f788.mp3',
                                    'length' => '41584968',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss fraud and illegal drugs under the following themes:
•class and racial dynamics of vice labelling 
•liberal media complicity in the otherising propaganda
•Capitalism hinders progressive reforms

We also take questions from listeners on drug legalisation and validity of entrapment in drug arrests.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:43:19',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '7',
                            'itunes:episodeType' => 'full',
                        ),
                        10 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'Why nations divorce: Biafra as a cautionary tale for Africa',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss the Biafran secession struggle under the following themes:
•Colonialism’s setup of ethnic bigotry 
•Mistakes of actors and avoidable bloodshed
•The present and future of secessionist agitations in Nigeria 

We also take questions from listeners on the lessons of the conflict and how to mend the existing divides.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/Why-nations-divorce-Biafra-as-a-cautionary-tale-for-Africa-ef3p7m',
                            'guid' =>
                            array(
                                '@value' => '1fb28445-ef5f-463b-b545-697b72d039f3',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sun, 07 Jun 2020 11:54:52 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/14852790/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-5-7%2F80208288-44100-2-927362b278835.mp3',
                                    'length' => '31268712',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss the Biafran secession struggle under the following themes:
•Colonialism’s setup of ethnic bigotry 
•Mistakes of actors and avoidable bloodshed
•The present and future of secessionist agitations in Nigeria 

We also take questions from listeners on the lessons of the conflict and how to mend the existing divides.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '01:05:08',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '6',
                            'itunes:episodeType' => 'full',
                        ),
                        11 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => '“I can’t breathe”: a call for an end to systemic racism heard around the world',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss Systemic Racism under the following themes:
•Systemic racism and white supremacy’s misdirection 
•Avoiding the trap of false black power
•Dictums/principles for a unraveling the systems

We also take questions from listeners on Black tax, Black superiority and increasing black gun ownership.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/I-cant-breathe-a-call-for-an-end-to-systemic-racism-heard-around-the-world-eeqa7b',
                            'guid' =>
                            array(
                                '@value' => '9e5673be-3d20-45ac-9bc9-d0e7f66c1570',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sun, 31 May 2020 10:26:37 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/14542507/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-4-31%2F78273528-44100-2-f17668030a1c2.mp3',
                                    'length' => '81428994',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss Systemic Racism under the following themes:
•Systemic racism and white supremacy’s misdirection 
•Avoiding the trap of false black power
•Dictums/principles for a unraveling the systems

We also take questions from listeners on Black tax, Black superiority and increasing black gun ownership.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '00:56:32',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '5',
                            'itunes:episodeType' => 'full',
                        ),
                        12 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'Hashtags and silence: How “Liberal Feminists” are killing equality.',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss Feminism under the following themes:
•History and Waves of Feminism 
•Problems with Liberal Feminism
•After 100 years, it’s time to improve Feminism

We also take questions from listeners on gender and it’s role in feminism, how the name feminism is polarizing and more.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/Hashtags-and-silence-How-Liberal-Feminists-are-killing-equality-eef5kf',
                            'guid' =>
                            array(
                                '@value' => '5e274ad3-bc41-44a4-b5fd-274a0ec27159',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Mon, 25 May 2020 21:21:43 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/14177359/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-4-25%2F76589229-48000-2-c2b953fd24c26.mp3',
                                    'length' => '70579368',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss Feminism under the following themes:
•History and Waves of Feminism 
•Problems with Liberal Feminism
•After 100 years, it’s time to improve Feminism

We also take questions from listeners on gender and it’s role in feminism, how the name feminism is polarizing and more.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '01:38:01',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '4',
                            'itunes:episodeType' => 'full',
                        ),
                        13 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'There are no Africans: how to make some and fix Pan-Africanism.',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss African Governance under the following themes:
•Pan-Africanism
•Constructing a new African Identity 
•Path and obstacles to African Unity

We also take questions from listeners on Structure of governance, ethnic, linguistic and economic differences between different parts of the continent and other obstacles to achieving Unity.',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/There-are-no-Africans-how-to-make-some-and-fix-Pan-Africanism-eebag7',
                            'guid' =>
                            array(
                                '@value' => '5e06c86a-8220-4041-b682-074d3f185df6',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Wed, 20 May 2020 21:30:20 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/14051271/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-4-20%2F75100258-48000-2-a291c0778ce69.mp3',
                                    'length' => '59433768',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss African Governance under the following themes:
•Pan-Africanism
•Constructing a new African Identity 
•Path and obstacles to African Unity

We also take questions from listeners on Structure of governance, ethnic, linguistic and economic differences between different parts of the continent and other obstacles to achieving Unity.',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '01:22:32',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '3',
                            'itunes:episodeType' => 'full',
                        ),
                        14 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'The miseducation system',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this episode we discuss Education under the following themes:
•Education as functionalism 
•Class/resource constraints on education 
•Redefining our education system 

We also take questions from listeners on legislative reforms to the education system, the feasibility of such reforms and more...',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/The-miseducation-system-ee4r7d',
                            'guid' =>
                            array(
                                '@value' => '1fbbee72-c2b9-4c1a-8b3c-7d6bc308f42b',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Sat, 16 May 2020 14:51:44 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/13839021/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fstaging%2F2020-4-16%2F73743066-44100-2-cfcdcb411c2cc.m4a',
                                    'length' => '60082143',
                                    'type' => 'audio/x-m4a',
                                ),
                            ),
                            'itunes:summary' => 'On this episode we discuss Education under the following themes:
•Education as functionalism 
•Class/resource constraints on education 
•Redefining our education system 

We also take questions from listeners on legislative reforms to the education system, the feasibility of such reforms and more...',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '01:01:54',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '2',
                            'itunes:episodeType' => 'full',
                        ),
                        15 =>
                        array(
                            'title' =>
                            array(
                                '@cdata' => 'Third World Economics: we’ll need more ~wine~ theories.',
                            ),
                            'description' =>
                            array(
                                '@cdata' => 'On this first episode we discuss third world economics under the following themes:

•The resource paradox
•The fallacy of comparative advantage
•The atrocity of debt forgiveness

We also take questions from listeners on debt forgiveness, Chinese culpability in Covid-19 and more...',
                            ),
                            'link' => 'https://anchor.fm/thought-experiments/episodes/Third-World-Economics-well-need-more-wine-theories-edq6bm',
                            'guid' =>
                            array(
                                '@value' => 'e515341d-daf9-4a5b-ae44-342d54b358e4',
                                '@attributes' =>
                                array(
                                    'isPermaLink' => 'false',
                                ),
                            ),
                            'dc:creator' =>
                            array(
                                '@cdata' => 'David Ejim',
                            ),
                            'pubDate' => 'Fri, 08 May 2020 21:53:45 GMT',
                            'enclosure' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'url' => 'https://anchor.fm/s/1f5c9468/podcast/play/13489974/https%3A%2F%2Fd3ctxlq1ktw2nl.cloudfront.net%2Fproduction%2F2020-4-8%2F71449224-48000-2-6bd9db68f16bb.mp3',
                                    'length' => '53851752',
                                    'type' => 'audio/mpeg',
                                ),
                            ),
                            'itunes:summary' => 'On this first episode we discuss third world economics under the following themes:

•The resource paradox
•The fallacy of comparative advantage
•The atrocity of debt forgiveness

We also take questions from listeners on debt forgiveness, Chinese culpability in Covid-19 and more...',
                            'itunes:explicit' => 'No',
                            'itunes:duration' => '01:14:47',
                            'itunes:image' =>
                            array(
                                '@value' => '',
                                '@attributes' =>
                                array(
                                    'href' => 'https://d3t3ozftmdmh3i.cloudfront.net/production/podcast_uploaded/5161610/5161610-1590779428702-3652c17fdf7de.jpg',
                                ),
                            ),
                            'itunes:season' => '1',
                            'itunes:episode' => '1',
                            'itunes:episodeType' => 'full',
                        ),
                    ),
                ),
                '@attributes' =>
                array(
                    'version' => '2.0',
                ),
            ),
        );
    }
}
