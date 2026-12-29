<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Einfache Versuchsbegrenzung auf Dateibasis (keine Datenbankmigration nötig).
 * Ist das Verzeichnis nicht beschreibbar, wird nicht gesperrt, sondern nur protokolliert.
 */
final class Throttle
{
    private const AUFBEWAHRUNG = 86400;

    public function __construct(private readonly string $verzeichnis)
    {
    }

    public static function standard(): self
    {
        return new self(dirname(__DIR__, 2) . '/var/throttle');
    }

    /**
     * Zählt einen Versuch. Liefert false, wenn im Zeitfenster (Sekunden) bereits $max Versuche liegen.
     */
    public function versuch(string $schluessel, int $max, int $fenster, ?int $jetzt = null): bool
    {
        $jetzt ??= time();
        if (!is_dir($this->verzeichnis) && !@mkdir($this->verzeichnis, 0700, true) && !is_dir($this->verzeichnis)) {
            error_log("Throttle: Verzeichnis {$this->verzeichnis} kann nicht angelegt werden.");
            return true;
        }
        $this->raeumeAuf($jetzt);

        $handle = @fopen($this->datei($schluessel), 'c+');
        if ($handle === false) {
            error_log("Throttle: Verzeichnis {$this->verzeichnis} ist nicht beschreibbar.");
            return true;
        }

        try {
            flock($handle, LOCK_EX);
            $gespeichert = json_decode((string) stream_get_contents($handle), true);
            $zeiten = array_values(array_filter(
                is_array($gespeichert) ? $gespeichert : [],
                static fn (mixed $t): bool => is_int($t) && $t > $jetzt - $fenster,
            ));
            if (count($zeiten) >= $max) {
                return false;
            }
            $zeiten[] = $jetzt;
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($zeiten));
            return true;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function zuruecksetzen(string $schluessel): void
    {
        $datei = $this->datei($schluessel);
        if (is_file($datei)) {
            @unlink($datei);
        }
    }

    private function datei(string $schluessel): string
    {
        return $this->verzeichnis . '/' . hash('sha256', $schluessel);
    }

    /** Entfernt gelegentlich alte Dateien, damit das Verzeichnis nicht unbegrenzt wächst. */
    private function raeumeAuf(int $jetzt): void
    {
        if (random_int(1, 100) !== 1) {
            return;
        }
        foreach (glob($this->verzeichnis . '/*') ?: [] as $datei) {
            if ((int) @filemtime($datei) < $jetzt - self::AUFBEWAHRUNG) {
                @unlink($datei);
            }
        }
    }
}
