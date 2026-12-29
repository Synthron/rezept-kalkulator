<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::token() . '">';
    }

    public static function verify(?string $token): bool
    {
        $erwartet = $_SESSION['_csrf'] ?? null;
        // Ohne Token in der Session ist jede Anfrage ungültig (hash_equals('', '') wäre true).
        return is_string($erwartet) && $erwartet !== ''
            && is_string($token) && hash_equals($erwartet, $token);
    }
}