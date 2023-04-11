<?php

return [
    'default' => 'test',
    'providers' => [
        'telegram' => [
            'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        ],
        'whatsapp' => [
            'bearer_token' => env('WHATSAPP_BEARER_TOKEN'),
            'phone_id' => env('WHATSAPP_PHONE_ID')
        ],
        'discord' => [
            'bot_token' => env('DISCORD_BOT_TOKEN'),
            'client_id' => env('DISCORD_CLIENT_ID'),
            'client_secret' => env('DISCORD_CLIENT_SECRET'),
            'redirect_uri' => (config('app.env') == 'production') ? 'http://localhost:3000' : 'https://tryflok.com',
            'member_auth_url' => env('DISCORD_MEMBER_AUTH_URL'),
            'owner_auth_url' => env('DISCORD_OWNER_AUTH_URL'),
        ]
    ],
];
