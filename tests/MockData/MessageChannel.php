<?php

namespace Tests\MockData;

class MessageChannel
{

    public static function getUserAccessToken(): array
    {

        return
            [
                'access_token' => "tjsebon64K9w2lwxULC65Hj8UNO9C5",
                "expires_in" => 604800,
                "refresh_token" => "9ufqQ2ZfOqsUbpatnZCOssnQDPkMA6",
                "scope" => "identify connections guilds.join guilds.members.read",
                "token_type" => "Bearer"
            ];
    }

    public static function generateStandardShowMessageChannelResponse(): array
    {
        return [
            'status_code',
            'message',
            'data' => [
                'messageChannel' => self::STANDARD_SHOW_STRUCTURE,
            ]
        ];
    }

    public static function generateStandardUpdateMessageChannelResponse(): array
    {
        return [
            'status_code',
            'message',
            'data' => [
                'messageChannel' => self::STANDARD_UPDATE_STRUCTURE,
            ]
        ];
    }

    public static function generateStandardGetMessageChannelAnalyticsResponse(): array
    {
        return [
            'status_code',
            'message',
            'data' => [
                'current_month_revenues',
                'previous_month_revenues',
                'current_month_subscriptions',
                'previous_month_subscriptions',
                'month_over_month_revenue_growth_decline',
                'month_over_month_subscription_growth_decline',
            ]
        ];
    }


    public static function getUserDetails(): array
    {

        return
            [

                "id" => "697338687502942279",
                "username" => "Doobie",
                "global_name" => null,
                "display_name" => null,
                "avatar" => "f6a0989037ee5f31dcda205aa25e7158",
                "avatar_decoration" => null,
                "discriminator" => "2748",
                "public_flags" => 0,

            ];
    }

    public static function getGuildDetails(): array
    {
        return
            [
                "id" => "782173275102380033",
                "name" => "doobie's server",
                "owner_id" => "697338687502942279",
                "roles" => [
                    0 => [
                        "id" => "782173275102380033",
                        "name" => "@everyone",
                        "description" => null,
                        "permissions" => 104320577,
                    ]
                ],
            ];
    }
    public static function getDiscordChannels(): array
    {
        return  [
            0 => [
                "id" => "782173275102380035",
                "type" => 4,
                "name" => "Voice Channels",
                "position" => 0
            ],
            1 => [
                "id" => "782173275102380036",
                "last_message_id" => "1091313662146388038",
                "type" => 0,
                "name" => "general-yassssiffieedd",
                "position" => 0,

            ],
            2 =>  [
                "id" => "1091143093673271367",
                "last_message_id" => "1091143703579602964",
                "type" => 0,
                "name" => "red",
                "position" => 1,

            ],
            3 =>  [
                "id" => "1091144615526158397",
                "type" => 0,
                "name" => "yassss",
                "position" => 2,

            ]
        ];
    }

    public static function createDiscordChannelInvite(): array
    {
        return  [
            "code" => "hABcenuh",
            "type" => 0,
            "expires_at" => "2023-04-07T03:47:24+00:00",
            "uses" => 0,
            "max_uses" => 0,
            "max_age" => 604800,
        ];
    }

    const STANDARD_SHOW_STRUCTURE = [
        'id',
        'group_channel_id',
        'group_name',
        'user_id',
        'provider',
        'type',
        'owner' => [
            'id',
            'email',
            'name',
            'username',
            'bio',
        ],
        'prices' => [
            [
                'id',
                'priceable_id',
                'priceable_type',
                'amount',
                'currency',
                'interval'
            ]
        ]
    ];

    const STANDARD_UPDATE_STRUCTURE = [
        'id',
        'group_channel_id',
        'group_name',
        'user_id',
        'provider',
        'type',
        'cover' => [],
        'owner' => [
            'id',
            'email',
            'name',
            'username',
            'bio',
        ],
        'prices' => [
            [
                'id',
                'priceable_id',
                'priceable_type',
                'amount',
                'currency',
                'interval'
            ]
        ]
    ];
}
