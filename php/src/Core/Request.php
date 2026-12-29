<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $pfad = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return rtrim($pfad, '/') ?: '/';
    }

    public function input(string $schluessel, ?string $standard = null): ?string
    {
        return $_POST[$schluessel] ?? $standard;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $_POST;
    }

    public function query(string $schluessel, ?string $standard = null): ?string
    {
        return $_GET[$schluessel] ?? $standard;
    }

    /** @return array<string, mixed>|null */
    public function file(string $schluessel): ?array
    {
        $datei = $_FILES[$schluessel] ?? null;
        return is_array($datei) && ($datei['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            ? $datei
            : null;
    }
}