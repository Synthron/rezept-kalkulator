<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }

    /** @return array{id: int, email: string}|null */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /** @param array{id: int, email: string} $user */
    public static function login(array $user): void
    {
        Session::regenerate();
        $_SESSION['user'] = [
            'id'    => (int) $user['id'],
            'email' => $user['email'],
        ];
    }

    public static function logout(): void
    {
        Session::destroy();
    }
}