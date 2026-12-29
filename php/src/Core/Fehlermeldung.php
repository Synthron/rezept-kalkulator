<?php

declare(strict_types=1);

namespace App\Core;

use App\Domain\EinheitenFehler;
use App\Domain\ImportFehler;
use App\Domain\ReferenzFehler;
use App\Domain\ZirkelbezugFehler;
use App\Repository\DoppelterNameFehler;
use App\Repository\InVerwendungFehler;

/**
 * Entscheidet, welche Fehlertexte dem Benutzer gezeigt werden dürfen.
 * Alles Unbekannte (z. B. Datenbankfehler) wird nur protokolliert.
 */
final class Fehlermeldung
{
    public const ALLGEMEIN = 'Es ist ein unerwarteter Fehler aufgetreten.';

    private const ANZEIGBAR = [
        \InvalidArgumentException::class,
        EinheitenFehler::class,
        ImportFehler::class,
        ReferenzFehler::class,
        ZirkelbezugFehler::class,
        DoppelterNameFehler::class,
        InVerwendungFehler::class,
    ];

    public static function fuer(\Throwable $fehler): string
    {
        foreach (self::ANZEIGBAR as $klasse) {
            if ($fehler instanceof $klasse) {
                return $fehler->getMessage();
            }
        }
        error_log((string) $fehler);
        return self::ALLGEMEIN;
    }
}
