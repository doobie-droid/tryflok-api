<?php

namespace App\Enums;

enum NotificationTokenProvider: string implements EnumInterface
{
    case Firebase = 'firebase';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
