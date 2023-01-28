<?php

namespace App\Jobs\Content;

use Illuminate\Bus\Queueable;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Services\Podcast\PodcastApi;
use App\Models\Asset;
use App\Models\Collection;
use App\Jobs\Content\MigratePodcastAudio as MigratePodcastAudioJob;
use App\Models\Podcast as PodcastModel;
use App\Traits\SendMail;
use Illuminate\Support\Str;

class MigratePodcastCollection implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SendMail;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $rssLink;
    public $digiverse;
    public $user;
    public $podcastError;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        //
        $this->rssLink = $data['rssLink'];
        $this->digiverse = $data['digiverse'];
        $this->user = $data['user'];
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        //

        $podcast = new PodcastApi;
        $response = $podcast->fetchPodcastData($this->rssLink);
        Log::info($response);
        if (!$response) {
            $this->podcastError = "You have entered an invalid Rss Link";
            $this->sendMail();
            return;
        }

        if (array_key_exists(0, $response["rss"]["channel"]["item"])) {
            $podcastArray = $response["rss"]["channel"]["item"];
        } else {
            $podcastArray = [];
            $podcastArray[0] = $response["rss"]["channel"]["item"];
        }
        
        $storage_provider = isset($response["rss"]["channel"]["generator"]) ? $response["rss"]["channel"]["generator"] : 'not_stated';

        if (isset($response["rss"]["channel"]["item"][0]["guid"]["@cdata"])) {
            $storage_provider_id = $response["rss"]["channel"]["item"][0]["guid"]["@cdata"];
        } else if (isset($response["rss"]["channel"]["item"][0]["guid"]["@value"])) {
            $storage_provider_id = $response["rss"]["channel"]["item"][0]["guid"]["@value"];
        } else {
            $storage_provider_id = Str::uuid();
        }

        if (isset($response["rss"]["channel"]["image"]["url"])) {
            $cover_image_url = $response["rss"]["channel"]["image"]["url"];
        } else if (isset($response["rss"]["channel"]["itunes:image"])) {
            $cover_image_url = $response["rss"]["channel"]["itunes:image"]["@attributes"]["href"];
        } else if (isset($response["rss"]["channel"]["image"][0])) {
            $cover_image_url = $response["rss"]["channel"]["image"][0]["url"];
        } else {
            $cover_image_url = 'not_stated';
        }
        $podcast_collection_cover_asset = Asset::create([
            'url' => $cover_image_url,
            'storage_provider' => $storage_provider,
            'storage_provider_id' => $storage_provider_id,
            'asset_type' => 'image',
            'mime_type' => 'image/jpeg',
            'processing_complete' => 1,
        ]);

        foreach ($podcastArray as $podcastitem) {
            if (array_key_exists("title", $podcastitem)) {
                $podcast_episode_title = isset($podcastitem["title"]["@cdata"]) ?
                    $podcastitem["title"]["@cdata"] :
                    $podcastitem['title'];
            } else {
                $podcast_episode_title = "untitled";
            }

            if (array_key_exists("pubDate", $podcastitem)) {
                $date_of_publish =
                    isset($podcastitem["pubDate"]["@cdata"]) ? $podcastitem["pubDate"]["@cdata"] :
                    $podcastitem['pubDate'];
            } else {
                $date_of_publish = null;
            }


            if (array_key_exists("description", $podcastitem)) {

                $podcast_episode_description = isset($podcastitem["description"]["@cdata"]) ? $podcastitem["description"]["@cdata"] : $podcastitem['description'];
            } else {
                $podcast_episode_description = "Summary not available....";
            }

            if (is_array($podcastitem["guid"])) {
                $podcast_audio_id = isset($podcastitem["guid"]["@cdata"]) ? $podcastitem["guid"]["@cdata"] : $podcastitem["guid"]["@value"];
            } else {
                $podcast_audio_id = $podcastitem["guid"] ? $podcastitem["guid"] : "not_stated";
            }
            $podcast_audio_link = (isset($podcastitem["enclosure"]["@attributes"]) ? $podcastitem["enclosure"]["@attributes"]["url"] : "not_stated");


            MigratePodcastAudioJob::dispatch([
                'user' => $this->user,
                'digiverse' => $this->digiverse,
                'description' => $podcast_episode_description,
                'title' => $podcast_episode_title,
                'audio_link' => $podcast_audio_link,
                'cover_picture_id' => $podcast_collection_cover_asset->id,
                'storage_provider' => $storage_provider,
                'storage_provider_id' => $podcast_audio_id,
                'date_of_publish' => $date_of_publish,
            ]);
        }

        PodcastModel::create([
            'digiverse_id' => $this->digiverse->id,
            'rss_link' => $this->rssLink,
            'number_of_episodes' => count($podcastArray),
            'cover_asset_id' => $podcast_collection_cover_asset->id,
            'most_recent_episode_date' => isset($response["rss"]["channel"]["item"][0])? strtotime($response["rss"]["channel"]["item"][0]["pubDate"]) : strtotime($response["rss"]["channel"]["item"]["pubDate"])
        ]);

        Log::info('End Migration of Podcast Collection');
    }

    public function failed(\Throwable $exception)

    {
        $this->podcastError = "Your podcast collection could not be added";
        $this->sendMail();
        Log::error($exception);
    }
}
