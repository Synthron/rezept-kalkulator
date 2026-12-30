<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimaler E-Mail-Versand über die PHP-Funktion mail().
 * Keine externe Abhängigkeit, passend für Shared Hosting ohne Composer.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $headers = implode("\r\n", [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ]);

        return @mail($to, self::subject($subject), $body, $headers);
    }

    private static function subject(string $subject): string
    {
        return '=?UTF-8?B?' . base64_encode($subject) . '?=';
    }
}
