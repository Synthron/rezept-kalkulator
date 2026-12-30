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

    public static function username(string $wert): bool
    {
        // Alphanumerisch plus Unterstrich und Bindestrich, 3–30 Zeichen.
        return preg_match('/^[A-Za-z0-9_-]{3,30}$/', $wert) === 1;
    }
}