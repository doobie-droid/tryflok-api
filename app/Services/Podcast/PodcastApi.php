<?php

namespace App\Services\Podcast;

use App\Services\Podcast\Main;
use App\Services\Podcast\Test;
use Illuminate\Support\Facades\Log;

class PodcastApi
{
    protected $driver;

    public function __construct()
    {
        // if (config('app.env') == 'testing') {
        //     $this->driver = new Test;
        // } else {
            
        //     $this->driver = new Main;
        // }
        $this->driver = new Test;
    }

    public function fetchPodcastData(string $rssLink): array
    {
        return $this->driver->fetchPodcastData($rssLink);
    }
}
