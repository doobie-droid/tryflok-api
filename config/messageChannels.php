<?php

return [
    'default' => 'test',
    'providers' => [
        'telegram' => [
            'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        ],
    ],
];