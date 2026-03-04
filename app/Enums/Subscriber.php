<?php

namespace App\Enums;

enum Subscriber: string
{
    case ACTIVE  = 'ACT-SB';
    case BLOCKED = 'BLD-SB';
    case SUCCESS = 'FSC-BL';
    case FAIL    = 'FFL-BL';
    case RENEW   = 'RSC-BL';

    public static function getValue(string $value): string
    {
        try {
            // Convert string to enum instance
            $status = Subscriber::from($value);

            // Define dynamic mapping (you can customize this)
            return match ($status) {
                self::ACTIVE, self::SUCCESS => 'active',
                self::BLOCKED              => 'blocked',
                self::FAIL                 => 'failed',
                self::RENEW                => 'renewed',
            };
        } catch (\ValueError) {
            // $value is not a valid enum backing value
            return 'unknown';
        }
    }
}
