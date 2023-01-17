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
        Log::info('Begin Migration of Podcast Collection');
        $podcast = new PodcastApi;
        $response = $podcast->fetchPodcastData($this->rssLink);
        if (!$response) {
            $this->podcastError = "You have entered an invalid Rss Link";
            $this->sendMail();
            return;
        }
        $podcastArray = $response["rss"]["channel"]["item"];
        $storage_provider = isset($response["rss"]["channel"]["generator"]) ? $response["rss"]["channel"]["generator"]: 'not_stated' ;
        if (isset($response["rss"]["channel"]["image"])) {
            $url = $response["rss"]["channel"]["image"]["url"];
        } else if (isset($response["rss"]["channel"]["itunes:image"])) {
            $url = $response["rss"]["channel"]["itunes:image"]["@attributes"]["href"];
        } else {
            $url = null;
        };
        $podcast_collection_cover_asset = Asset::create([
            'url' => $url,
            'storage_provider' => $storage_provider,
            'storage_provider_id' => (isset($response["rss"]["channel"]["item"][0]["guid"]["@cdata"]) ? $response["rss"]["channel"]["item"][0]["guid"]["@cdata"] : $response["rss"]["channel"]["item"][0]["guid"]["@value"]),
            'asset_type' => 'image',
            'mime_type' => 'image/jpeg',
            'processing_complete' => 1,
        ]);
        
        foreach ($podcastArray as $podcastitem) {
            MigratePodcastAudioJob::dispatch([
                'user' => $this->user,
                'digiverse' => $this->digiverse,
                'description' => (isset($podcastitem["description"]["@cdata"]) ? $podcastitem["description"]["@cdata"] : $podcastitem["description"]),
                'title' => (isset($podcastitem["title"]["@cdata"]) ? $podcastitem["title"]["@cdata"] : $podcastitem["title"]),
                'audio_link' => (isset($podcastitem["enclosure"]["@attributes"]) ? $podcastitem["enclosure"]["@attributes"]["url"] : null),
                'cover_picture_id' => $podcast_collection_cover_asset->id,
                'storage_provider'=>$storage_provider,
                'storage_provider_id'=>(isset($podcastitem["guid"]["@cdata"]) ? $podcastitem["guid"]["@cdata"]: $podcastitem["guid"]["@value"])
            ]);
        }
        
        PodcastModel::create([
            'digiverse_id' => $this->digiverse->id,
            'rss_link' => $this->rssLink,
            'number_of_episodes' => count($podcastArray),
            'cover_asset_id'=> $podcast_collection_cover_asset->id,
            'most_recent_episode_date' => strtotime($response["rss"]["channel"]["item"][0]["pubDate"])
        ]);

        Log::info('End Migration of Podcast Collection');
       
    }

    public function failed(\Throwable $exception)

    {
        $this->sendMail();
        Log::error($exception);
    }
}
