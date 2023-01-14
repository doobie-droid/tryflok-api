<?php

namespace App\Services\Podcast;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Middleware;
use App\Services\API;
use Illuminate\Support\Facades\Log;

class PodcastApi extends API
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

    public function fetchPodcastData(string $rssLink)
    {
        try {
            $response = $this->getClient()->GET($rssLink);
            $stringResponse = $response->getBody()->getContents();
            $objectResponse = simplexml_load_string($stringResponse);
            if ($type == 'xml') {
                return $objectResponse;
            }
            $array = $this->xmlObjToArr($objectResponse);
            if ($array["name"] == 'rss') {
                return $array["children"]["channel"][0]["children"];
            }
        } catch (ClientException $exception) {
            return response()->json([
                'status' => false,
                'status_code' => $exception->getCode(),
                'message' => $exception->getMessage(),
            ])->getData();
        }
    }
}
