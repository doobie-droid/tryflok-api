<?php

namespace App\Services\Podcast;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class Test
{
    protected $base_url;
    protected $secret;

    public function __construct()
    {
        // 
        $this->base_url = "";
    }

    public function baseUrl(): string
    {
        return '';
    }

    public function fetchPodcastData(string $rssLink): array
    {


        $response = json_decode((string) Cache::get($rssLink), true);
       
        return $response;
    }
}
