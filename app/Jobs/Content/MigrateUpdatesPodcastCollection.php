<?php

namespace App\Jobs\Content;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Collection;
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
        $user = $digiverse->owner;
        $cover_asset_id = $this->podcast->cover_asset_id;
        $podcast = new PodcastApi;
        $response = $podcast->fetchPodcastData($rss_link);
        $podcastArray = $response["rss"]["channel"]["item"];
        
        if (isset($response["rss"]["channel"]["image"])) {
            $url = $response["rss"]["channel"]["image"]["url"];
        } else if (isset($response["rss"]["channel"]["itunes:image"])) {
            $url = $response["rss"]["channel"]["itunes:image"]["@attributes"]["href"];
        } else {
            $url = null;
        };

        
        $flok_most_recent_episode = $this->podcast->most_recent_episode_date; 
        $rss_most_recent_episode = strtotime($podcastArray[0]["pubDate"]);

        
        if($rss_most_recent_episode > $flok_most_recent_episode){
            foreach($podcastArray as $podcastitem){
                if (strtotime($podcastitem["pubDate"]) > $flok_most_recent_episode){
                    MigratePodcastAudioJob::dispatch([
                        'user' => $user,
                        'digiverse' => $digiverse,
                        'description' => (isset($podcastitem["description"]["@cdata"]) ? $podcastitem["description"]["@cdata"] : $podcastitem["description"]),
                        'title' => (isset($podcastitem["title"]["@cdata"]) ? $podcastitem["title"]["@cdata"] : $podcastitem["title"]),
                        'audio_link' => (isset($podcastitem["enclosure"]["@attributes"]) ? $podcastitem["enclosure"]["@attributes"]["url"] : null),
                        'cover_picture_id' => $cover_asset_id,
                        'storage_provider' => (isset($response["rss"]["channel"]["generator"]) ? $response["rss"]["channel"]["generator"]: 'not_stated' ),
                        'storage_provider_id' => (isset($podcastitem["guid"]["@cdata"]) ? $podcastitem["guid"]["@cdata"] : $podcastitem["guid"]["@value"])
                    ]);
                }else{
                    $this->podcast->number_of_episodes = count($podcastArray);
                    $this->podcast->most_recent_episode_date = $rss_most_recent_episode;
                    $cover_picture = $this->podcast->coverAsset();
                    $cover_picture->url = $url;
                    $this->podcast->save();
                    $cover_picture->save();
                    return;
                }
            }
        }else{
            return;
        };
        
        

    }

    public function failed(\Throwable $exception)

    {
        $this->podcastError = "Your podcast collection could not be updated";
        $this->sendMail();
        Log::error($exception);
    }
}
