<?php

namespace App\Services\MessageChannels\Discord;


use Illuminate\Support\Facades\Cache;


class TestClient
{
    protected $base_url;

    public function __construct()
    {
        $this->base_url = 'https://discord.com/api/';
    }
}
