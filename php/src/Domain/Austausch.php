<?php

declare(strict_types=1);

namespace App\Domain;

class ImportFehler extends \RuntimeException
{
}

final class PaketPosition
{
    public function __construct(
        public readonly string $menge,
        public readonly string $einheit,
        public readonly ?string $artikel = null,
        public readonly ?string $zwischenprodukt = null,
    ) {
    }
}

final class PaketRezept
{
    /** @param list<PaketPosition> $positionen */
    public function __construct(
        public readonly Rezept $kopf,
        public readonly array $positionen,
    ) {
    }
}

final class Paket
{
    /** @param list<Artikel> $artikel @param list<PaketRezept> $rezepte */
    public function __construct(
        public readonly array $artikel,
        public readonly array $rezepte,
    ) {
    }
}

final class Austausch
{
    public const FORMAT = 'herstellkosten-kalkulator/rezepte';
    public const VERSION = 1;

    /**
     * @param list<int> $rezeptIds
     * @param list<Artikel> $artikel
     * @param list<Rezept> $rezepte
     * @return array<string, mixed>
     */
    public static function exportiere(array $rezeptIds, array $artikel, array $rezepte): array
    {
        $artikelNachId = [];
        foreach ($artikel as $a) {
            $artikelNachId[$a->id] = $a;
        }
        $rezeptNachId = [];
        foreach ($rezepte as $r) {
            $rezeptNachId[$r->id] = $r;
        }

        $reihenfolge = [];
        $besucht = [];
        $besuche = function (int $rezeptId) use (&$besuche, &$reihenfolge, &$besucht, $rezeptNachId): void {
            if (isset($besucht[$rezeptId])) {
                return;
            }
            $besucht[$rezeptId] = true;
            $rezept = $rezeptNachId[$rezeptId];
            foreach ($rezept->positionen as $position) {
                if ($position->zwischenproduktId !== null) {
                    $besuche($position->zwischenproduktId);
                }
            }
            $reihenfolge[] = $rezept;
        };
        foreach ($rezeptIds as $id) {
            $besuche($id);
        }

        $benoetigt = [];
        foreach ($reihenfolge as $r) {
            foreach ($r->positionen as $p) {
                if ($p->artikelId !== null) {
                    $benoetigt[$p->artikelId] = true;
                }
            }
        }
        $artikelListe = [];
        foreach (array_keys($benoetigt) as $id) {
            $artikelListe[] = $artikelNachId[$id];
        }
        usort($artikelListe, static fn (Artikel $a, Artikel $b): int => strcasecmp($a->name, $b->name));

        return [
            'format'  => self::FORMAT,
            'version' => self::VERSION,
            'artikel' => array_map(static fn (Artikel $a): array => [
                'name'            => $a->name,
                'kategorie'       => $a->kategorie->value,
                'gebinde_menge'   => $a->gebindeMenge,
                'gebinde_einheit' => $a->gebindeEinheit,
                'gebinde_preis'   => $a->gebindePreis,
                'lieferant'       => $a->lieferant,
                'notiz'           => $a->notiz,
            ], $artikelListe),
            'rezepte' => array_map(static fn (Rezept $r): array => [
                'name'             => $r->name,
                'ausbeute_menge'   => $r->ausbeuteMenge,
                'ausbeute_einheit' => $r->ausbeuteEinheit,
                'notiz'            => $r->notiz,
                'positionen'       => array_map(
                    static function (RezeptPosition $p) use ($artikelNachId, $rezeptNachId): array {
                        $eintrag = [
                            'menge'   => $p->menge,
                            'einheit' => $p->einheit,
                        ];
                        if ($p->artikelId !== null) {
                            $eintrag['artikel'] = $artikelNachId[$p->artikelId]->name;
                        } else {
                            $eintrag['zwischenprodukt'] = $rezeptNachId[$p->zwischenproduktId]->name;
                        }
                        return $eintrag;
                    },
                    $r->positionen,
                ),
            ], $reihenfolge),
        ];
    }

    public static function paketAusJson(mixed $daten): Paket
    {
        if (!is_array($daten) || ($daten['format'] ?? null) !== self::FORMAT) {
            throw new ImportFehler('Die Datei ist keine Rezept-Exportdatei dieses Tools.');
        }
        if (($daten['version'] ?? null) !== self::VERSION) {
            throw new ImportFehler('Nicht unterstützte Dateiversion: ' . var_export($daten['version'] ?? null, true) . '.');
        }

        $artikel = [];
        foreach (self::liste($daten, 'artikel', 'Datei') as $nr => $eintrag) {
            $artikel[] = self::artikel($eintrag, $nr + 1);
        }
        $rezepte = [];
        foreach (self::liste($daten, 'rezepte', 'Datei') as $nr => $eintrag) {
            $rezepte[] = self::rezept($eintrag, $nr + 1);
        }
        self::pruefeEindeutig(array_map(static fn (Artikel $a): string => $a->name, $artikel), 'Artikel');
        self::pruefeEindeutig(array_map(static fn (PaketRezept $r): string => $r->kopf->name, $rezepte), 'Rezept');

        return new Paket($artikel, $rezepte);
    }

    /** @return list<mixed> */
    private static function liste(array $obj, string $schluessel, string $kontext): array
    {
        $wert = $obj[$schluessel] ?? [];
        if (!is_array($wert) || !array_is_list($wert)) {
            throw new ImportFehler("$kontext: '$schluessel' muss eine Liste sein.");
        }
        return $wert;
    }

    private static function text(array $obj, string $schluessel, string $kontext, bool $pflicht = true): string
    {
        $wert = $obj[$schluessel] ?? null;
        if ($wert === null && !$pflicht) {
            return '';
        }
        if (!is_string($wert)) {
            throw new ImportFehler("$kontext: '$schluessel' fehlt oder ist kein Text.");
        }
        return $wert;
    }

    private static function zahl(array $obj, string $schluessel, string $kontext): string
    {
        $wert = $obj[$schluessel] ?? null;
        if (is_bool($wert) || (!is_string($wert) && !is_int($wert) && !is_float($wert))) {
            throw new ImportFehler("$kontext: '$schluessel' fehlt oder ist keine Zahl.");
        }
        return (string) $wert;
    }

    /** @return array<string, mixed> */
    private static function objekt(mixed $eintrag, string $kontext): array
    {
        if (!is_array($eintrag)) {
            throw new ImportFehler("$kontext: ungültiger Eintrag.");
        }
        return $eintrag;
    }

    private static function artikel(mixed $eintrag, int $nr): Artikel
    {
        $kontext = "Artikel $nr";
        $e = self::objekt($eintrag, $kontext);
        try {
            return new Artikel(
                null,
                self::text($e, 'name', $kontext),
                self::text($e, 'kategorie', $kontext),
                self::zahl($e, 'gebinde_menge', $kontext),
                self::text($e, 'gebinde_einheit', $kontext),
                self::zahl($e, 'gebinde_preis', $kontext),
                self::text($e, 'lieferant', $kontext, false),
                self::text($e, 'notiz', $kontext, false),
            );
        } catch (ImportFehler $fehler) {
            throw $fehler;
        } catch (\InvalidArgumentException $fehler) {
            throw new ImportFehler("$kontext (" . ($e['name'] ?? '') . "): " . $fehler->getMessage());
        }
    }

    private static function rezept(mixed $eintrag, int $nr): PaketRezept
    {
        $kontext = "Rezept $nr";
        $e = self::objekt($eintrag, $kontext);
        try {
            $kopf = new Rezept(
                null,
                self::text($e, 'name', $kontext),
                self::zahl($e, 'ausbeute_menge', $kontext),
                self::text($e, 'ausbeute_einheit', $kontext),
                [],
                self::text($e, 'notiz', $kontext, false),
            );
        } catch (ImportFehler $fehler) {
            throw $fehler;
        } catch (\InvalidArgumentException $fehler) {
            throw new ImportFehler("$kontext (" . ($e['name'] ?? '') . "): " . $fehler->getMessage());
        }

        $kontext = "Rezept '{$kopf->name}'";
        $positionen = [];
        foreach (self::liste($e, 'positionen', $kontext) as $i => $p) {
            $positionen[] = self::position($p, "$kontext, Position " . ($i + 1));
        }
        return new PaketRezept($kopf, $positionen);
    }

    private static function position(mixed $eintrag, string $kontext): PaketPosition
    {
        $e = self::objekt($eintrag, $kontext);
        $artikel = self::text($e, 'artikel', $kontext, false) ?: null;
        $zwischenprodukt = self::text($e, 'zwischenprodukt', $kontext, false) ?: null;
        if (($artikel === null) === ($zwischenprodukt === null)) {
            throw new ImportFehler("$kontext: braucht genau 'artikel' oder 'zwischenprodukt'.");
        }
        try {
            $geprueft = new RezeptPosition(
                self::zahl($e, 'menge', $kontext),
                self::text($e, 'einheit', $kontext),
                artikelId: 0,
            );
        } catch (ImportFehler $fehler) {
            throw $fehler;
        } catch (\InvalidArgumentException $fehler) {
            throw new ImportFehler("$kontext: " . $fehler->getMessage());
        }
        return new PaketPosition($geprueft->menge, $geprueft->einheit, $artikel, $zwischenprodukt);
    }

    /** @param list<string> $namen */
    private static function pruefeEindeutig(array $namen, string $art): void
    {
        $gesehen = [];
        foreach ($namen as $name) {
            $schluessel = mb_strtolower($name);
            if (isset($gesehen[$schluessel])) {
                throw new ImportFehler("$art '$name' kommt in der Datei mehrfach vor.");
            }
            $gesehen[$schluessel] = true;
        }
    }
}