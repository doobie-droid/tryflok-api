<?php

namespace App\Enums;

/**
 * NotificationTokenProvider enum class representing the possible notification token providers.
 */
class NotificationTokenProvider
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

    /**
     * Check if a given value is a valid enum value.
     *
     * @param string $value
     * @return bool
     */
    public static function isValid(string $value): bool
    {
        return in_array($value, self::values(), true);
    }
}
