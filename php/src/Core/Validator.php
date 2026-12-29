<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function email(string $wert): bool
    {
        return filter_var($wert, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function password(string $wert): bool
    {
        return strlen($wert) >= 8;
    }
}