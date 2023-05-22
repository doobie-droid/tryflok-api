<?php

namespace App\Enums;

/**
 * NotificationTokenProvider enum class representing the possible notification token providers.
 */
class NotificationTokenProvider implements EnumInterface
{
    private const FIREBASE = 'firebase';

    /**
     * Get all the available enum values.
     *
     * @return array
     */
    public static function values(): array
    {
        return [
            self::FIREBASE,
        ];
    }
}
