<?php

namespace App\Enums;

enum AccessLevel: string implements EnumInterface
{
    case Viewer = 'viewer';
    case Editor = 'editor';
    case Administrator = 'administrator';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}