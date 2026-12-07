<?php

namespace App\Support;

class Nic
{
    /** Old format 9 digits + V/X, or new format 12 digits. */
    public const PATTERN = '/^(\d{9}[VX]|\d{12})$/';

    public static function normalise(?string $nic): string
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $nic));
    }

    public static function isValid(?string $nic): bool
    {
        return (bool) preg_match(self::PATTERN, self::normalise($nic));
    }
}
