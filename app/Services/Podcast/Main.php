<?php

namespace App\Services\Podcast;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Middleware;
use App\Services\API;
use Illuminate\Support\Facades\Log;
use Verdant\XML2Array;

use function PHPSTORM_META\type;

class Main extends API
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

    public function fetchPodcastData(string $rssLink):array
    {
        try {
            $response = $this->getClient()->GET($rssLink);
            $xmlResponse = $response->getBody()->getContents();
            $array = XML2Array::createArray($xmlResponse);
            Log::info($array);
            return $array;
        } catch (ClientException $exception) {
            return response()->json([
                'status' => false,
                'status_code' => $exception->getCode(),
                'message' => $exception->getMessage(),
            ])->getData();
        }
    }
}
