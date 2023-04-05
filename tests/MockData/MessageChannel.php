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
}
