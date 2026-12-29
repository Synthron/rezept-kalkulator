<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    /** @param array<string, mixed> $daten */
    public static function render(string $template, array $daten = []): string
    {
        extract($daten, EXTR_SKIP);
        ob_start();
        require dirname(__DIR__, 2) . '/templates/' . $template . '.php';
        return (string) ob_get_clean();
    }

    public static function e(mixed $wert): string
    {
        return htmlspecialchars((string) $wert, ENT_QUOTES, 'UTF-8');
    }
}