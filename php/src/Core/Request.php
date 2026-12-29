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
        $wert = $_POST[$schluessel] ?? null;
        return is_string($wert) ? $wert : $standard;
    }

    /**
     * Formularfeld mit mehreren Werten (name="feld[]"). Alles außer Texten wird verworfen.
     *
     * @return array<int|string, string>
     */
    public function liste(string $schluessel): array
    {
        $wert = $_POST[$schluessel] ?? null;
        return is_array($wert) ? array_filter($wert, 'is_string') : [];
    }

    public function query(string $schluessel, ?string $standard = null): ?string
    {
        $wert = $_GET[$schluessel] ?? null;
        return is_string($wert) ? $wert : $standard;
    }

    /** @return array<string, mixed>|null */
    public function file(string $schluessel): ?array
    {
        $datei = $_FILES[$schluessel] ?? null;
        // Mehrfach-Uploads (name="feld[]") liefern Arrays und werden ignoriert.
        return is_array($datei) && is_int($datei['error'] ?? null) && $datei['error'] !== UPLOAD_ERR_NO_FILE
            ? $datei
            : null;
    }
}