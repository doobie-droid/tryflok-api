<?php

namespace App\Jobs\Content;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Collection;
use App\Models\Asset;
use Illuminate\Support\Facades\Log;
use App\Services\Podcast\PodcastApi;
use App\Traits\SendMail;
use App\Jobs\Content\MigratePodcastAudio as MigratePodcastAudioJob;

class MigrateUpdatesPodcastCollection implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SendMail;
    /**
     * Create a new job instance.
     *
     * @return void
     */

    public $podcast;
    public $podcastError;
    public $user;

    public function __construct($data)
    {

        $this->podcast = $data['podcast'];
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $rss_link = $this->podcast->rss_link;
        $digiverse = Collection::where('id', $this->podcast->digiverse_id)->where('type', 'digiverse')->first();
        $this->user = $digiverse->owner;
        $cover_asset_id = $this->podcast->cover_asset_id;
        $podcast = new PodcastApi;
        $response = $podcast->fetchPodcastData($rss_link);


        if (array_key_exists(0, $response["rss"]["channel"]["item"])) {
            $podcastArray = $response["rss"]["channel"]["item"];
        } else {
            $podcastArray = [];
            $podcastArray[0] = $response["rss"]["channel"]["item"];
        }

        $storage_provider = isset($response["rss"]["channel"]["generator"]) ? $response["rss"]["channel"]["generator"] : 'not_stated';

        if (isset($response["rss"]["channel"]["image"]["url"])) {
            $cover_image_url = $response["rss"]["channel"]["image"]["url"];
        } else if (isset($response["rss"]["channel"]["itunes:image"])) {
            $cover_image_url = $response["rss"]["channel"]["itunes:image"]["@attributes"]["href"];
        } else if (isset($response["rss"]["channel"]["image"][0])) {
            $cover_image_url = $response["rss"]["channel"]["image"][0]["url"];
        } else {
            $cover_image_url = 'not_stated';
        }

        $flok_most_recent_episode = $this->podcast->most_recent_episode_date;
        
        $rss_most_recent_episode = strtotime($podcastArray[0]["pubDate"]);


        if ($rss_most_recent_episode <= $flok_most_recent_episode) {
            return;
        }
        foreach ($podcastArray as $podcastitem) {
            if (strtotime($podcastitem["pubDate"]) > $flok_most_recent_episode) {
                if (array_key_exists("title", $podcastitem)) {
                    $podcast_episode_title = isset($podcastitem["title"]["@cdata"]) ? $podcastitem["title"]["@cdata"] : $podcastitem['title'];
                } else {
                    $podcast_episode_title = "untitled";
                }
                if (array_key_exists("description", $podcastitem)) {

                    $podcast_episode_description = isset($podcastitem["description"]["@cdata"]) ? $podcastitem["description"]["@cdata"] : $podcastitem['description'];
                } else {
                    $podcast_episode_description = "Summary not available....";
                }

                if (array_key_exists("pubDate", $podcastitem)) {
                    $date_of_publish =
                    isset($podcastitem["pubDate"]["@cdata"]) ? $podcastitem["pubDate"]["@cdata"] :
                    $podcastitem['pubDate'];
                } else {
                    $date_of_publish = null;
                }

                if (is_array($podcastitem["guid"])) {
                    $podcast_audio_id = isset($podcastitem["guid"]["@cdata"]) ? $podcastitem["guid"]["@cdata"] : $podcastitem["guid"]["@value"];
                } else {
                    $podcast_audio_id = $podcastitem["guid"] ? $podcastitem["guid"] : "not_stated";
                }

                $podcast_audio_link = (isset($podcastitem["enclosure"]["@attributes"]) ? $podcastitem["enclosure"]["@attributes"]["url"] : "not_stated");

                MigratePodcastAudioJob::dispatch([
                    'user' => $this->user,
                    'digiverse' => $digiverse,
                    'description' => $podcast_episode_description,
                    'title' => $podcast_episode_title,
                    'audio_link' => $podcast_audio_link,
                    'cover_picture_id' => $cover_asset_id,
                    'storage_provider' => $storage_provider,
                    'storage_provider_id' => $podcast_audio_id,
                    'date_of_publish' => $date_of_publish,
                ]);
            } else {
                $this->podcast->number_of_episodes = count($podcastArray);
                $this->podcast->most_recent_episode_date = $rss_most_recent_episode;
                $cover_picture = Asset::where('id', $this->podcast->coverAsset->id)->first();
                $cover_picture->url = $cover_image_url;
                $this->podcast->save();
                $cover_picture->save();
                return;
            }
        }
        Log::info('End Migration of Podcast Collection Updates');
    }

    public function failed(\Throwable $exception)

    {
        $this->podcastError = "Your podcast collection could not be updated";
        $this->sendMail();
        Log::error($exception);
    }
}
