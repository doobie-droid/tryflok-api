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
use App\Models\Content;
use App\Models\Asset;
use App\Models\Collection;
use Illuminate\Support\Str;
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
        Log::info('tha job is definitely getting called');
        $rssLink = $this->rssLink;
        $digiverse = $this->digiverse;
        $user = $this->user;
        $podcast = new PodcastApi;
        $response = $podcast->fetchPodcastData($rssLink);
        if (!$response) {
            $this->podcastError = "You have entered an invalid Rss Link";
            $this->sendMail();
            return;
        }
        $podcastArray = $response["rss"]["channel"]["item"];

        if (isset($response["rss"]["channel"]["image"])) {
            $url = $response["rss"]["channel"]["image"]["url"];
        } else if (isset($response["rss"]["channel"]["itunes:image"])) {
            $url = $response["rss"]["channel"]["itunes:image"]["@attributes"]["href"];
        } else {
            $url = null;
        };
        $podcast_collection_cover_asset = Asset::create([
            'url' => $url,
            'storage_provider' => 'public-s3',
            'storage_provider_id' => 'public-s3',
            'asset_type' => 'image',
            'mime_type' => 'image/jpeg',
            'processing_complete' => 1,
        ]);

        foreach ($podcastArray as $podcastitem) {
            MigratePodcastAudioJob::dispatch([
                'user' => $this->user,
                'digiverse' => $digiverse,
                'description' => (isset($podcastitem["description"]["@cdata"]) ? $podcastitem["description"]["@cdata"] : $podcastitem["description"]),
                'title' => (isset($podcastitem["title"]["@cdata"]) ? $podcastitem["title"]["@cdata"] : $podcastitem["title"]),
                'published_date' => $podcastitem["pubDate"],
                'audio_link' => (isset($podcastitem["enclosure"]["@attributes"]) ? $podcastitem["enclosure"]["@attributes"]["url"] : null),
                'cover_picture_id' => $podcast_collection_cover_asset->id,
            ]);
        }
    }

    public function failed(\Throwable $exception)

    {
        $this->sendMail();
        Log::error($exception);
    }
}
