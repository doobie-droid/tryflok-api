<?php

namespace App\Jobs\Content;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Traits\SendMail;
use Illuminate\Support\Facades\Log;
use App\Models\Content;
use App\Models\Asset;
use Illuminate\Support\Str;

class MigratePodcastAudio implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SendMail;


    public $user;
    public $podcastError;
    public $title;
    public $audio_link;
    public $digiverse;
    public $description;
    public $cover_picture_id;
    public $storage_provider_id;
    public $storage_provider;
    public $date_of_publish;

    public function __construct($data)
    {
        $this->digiverse = $data['digiverse'];
        $this->user = $data['user'];
        $this->audio_link = $data['audio_link'];
        $this->title = $data['title'];
        $this->description = $data['description'];
        $this->cover_picture_id = $data['cover_picture_id'];
        $this->storage_provider_id = $data['storage_provider_id'];
        $this->storage_provider = $data['storage_provider'];
        $this->date_of_publish = $data['date_of_publish'];
    }

    public function handle()
    {
        if ($this->title === "untitled") {
            $this->podcastError = "The podcast with id number {$this->storage_provider_id} was not added because there is no title ";
            $this->sendMail();
            return;
        }
        if ($this->audio_link === "not_stated") {
            $this->podcastError = "The podcast with title {$this->title} was not added because there is no audio file ";
            $this->sendMail();
            return;
        }
        $content = Content::create([
            'title' => $this->title,
            'description' => $this->description,
            'user_id' => $this->user->id,
            'type' => 'audio',
            'is_available' => 1,
            'approved_by_admin' => 1,
            'show_only_in_digiverses' => 1,
            'live_status' => 'inactive',
            'live_type'=>'podcast',
            'is_challenge' => 0,
        ]);

        $audio_asset = Asset::create([
            'url' => $this->audio_link,
            'storage_provider' => $this->storage_provider,
            'storage_provider_id' => $this->storage_provider_id,
            'asset_type' => 'audio',
            'mime_type' => 'audio/mpeg',
            'processing_complete' => 1,
        ]);

        if($this->date_of_publish){
            $content->created_at = $this->date_of_publish;
            $audio_asset->created_at = $this->date_of_publish;
            $content->save();
            $audio_asset->save();
        }

        $content->assets()->attach($audio_asset->id, [
            'id' => Str::uuid(),
            'purpose' => 'content-asset',
        ]);

        $content->assets()->attach($this->cover_picture_id, [
            'id' => Str::uuid(),
            'purpose' => 'cover',
        ]);

        $content->prices()->create([
            'interval' => 'one-off',
            'interval_amount' => 1,
        ]);

        $this->digiverse->contents()->attach($content->id, [
            'id' => Str::uuid(),
        ]);
        $content->benefactors()->create([
            'user_id' => $this->user->id,
            'share' => 100,
        ]);

        Log::info('End Migration of Podcast Audio');
    }

    public function failed(\Throwable $exception)
    {
        $this->podcastError = "The podcast with title {$this->title} could not be added";
        $this->sendMail();
        Log::error($exception);
    }
}
