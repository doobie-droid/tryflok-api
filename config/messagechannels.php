<?php

return [
    'default' => 'test',
    'providers' => [
        'whatsapp' => [
            'bearer_token' => env('WHATSAPP_BEARER_TOKEN'),
            'phone_id' => env('WHATSAPP_PHONE_ID')
        ],
    ],
];
