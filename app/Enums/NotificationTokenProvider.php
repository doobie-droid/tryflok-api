<?php

namespace App\Enums;

use Spatie\Enum\Enum;
/**
 * @method static self firebase()
 *
 * @method static bool isFirebase(int|string $value = null)
 */
class NotificationTokenProvider extends Enum
{
    
     const MAP_VALUE = [
        'firebase' => 'firebase',
    ];
    
}
