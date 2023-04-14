<?php

return [
    'default' => 'test',
    'user' => [
        //The period after which users are kicked out if subscription is not renewed
        'channel_removal' => 3,
    ],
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
            'redirect_uri' => (config('app.url') == 'https://tryflok.com') ? 'https://tryflok.com/creator/community/community-group' :
                'http://localhost:3000/creator/community/community-group',
            'member_auth_url' => env('DISCORD_MEMBER_AUTH_URL'),
            'owner_auth_url' => env('DISCORD_OWNER_AUTH_URL'),
        ]
    ],
];
