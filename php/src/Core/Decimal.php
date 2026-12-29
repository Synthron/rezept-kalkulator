<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Exakte Dezimalarithmetik über bcmath (Spiegel von Pythons Decimal).
 * Alle Werte werden als Strings geführt; niemals float für Geld/Mengen verwenden.
 */
final class Decimal
{
    private const SCALE = 20;

    public static function assertAvailable(): void
    {
        if (!extension_loaded('bcmath')) {
            throw new RuntimeException('Die PHP-Erweiterung bcmath ist nicht aktiviert.');
        }
    }

    public static function parse(mixed $wert): string
    {
        if (is_int($wert)) {
            $s = (string) $wert;
        } elseif (is_float($wert)) {
            $s = (string) $wert;
        } elseif (is_string($wert)) {
            $s = trim($wert);
        } else {
            throw new \InvalidArgumentException("'$wert' ist keine gültige Zahl.");
        }

        $s = str_replace(',', '.', $s);
        if (!preg_match('/^-?\d+(\.\d+)?$/', $s)) {
            throw new \InvalidArgumentException("'$wert' ist keine gültige Zahl.");
        }

        return self::normalize($s);
    }

    public static function normalize(string $wert): string
    {
        if (str_contains($wert, '.')) {
            $wert = rtrim(rtrim($wert, '0'), '.');
        }
        if ($wert === '' || $wert === '-' || $wert === '-0') {
            return '0';
        }
        return $wert;
    }

    public static function requirePositive(string $wert, string $bezeichnung, bool $darfNull = false): string
    {
        $cmp = self::cmp($wert, '0');
        if ($cmp < 0 || ($cmp === 0 && !$darfNull)) {
            $grenze = $darfNull ? 'mindestens 0' : 'größer als 0';
            throw new \InvalidArgumentException("$bezeichnung muss $grenze sein (ist $wert).");
        }
        return $wert;
    }

    public static function add(string $a, string $b): string
    {
        return self::normalize(bcadd($a, $b, self::SCALE));
    }

    public static function sub(string $a, string $b): string
    {
        return self::normalize(bcsub($a, $b, self::SCALE));
    }

    public static function mul(string $a, string $b): string
    {
        return self::normalize(bcmul($a, $b, self::SCALE));
    }

    public static function div(string $a, string $b): string
    {
        if (self::cmp($b, '0') === 0) {
            throw new \InvalidArgumentException('Division durch null.');
        }
        return self::normalize(bcdiv($a, $b, self::SCALE));
    }

    public static function cmp(string $a, string $b): int
    {
        return bccomp($a, $b, self::SCALE);
    }

    public static function isZero(string $wert): bool
    {
        return self::cmp($wert, '0') === 0;
    }

    public static function abs(string $wert): string
    {
        return ltrim($wert, '-');
    }

    /** Rundet einen nicht-negativen Wert auf die nächste ganze Zahl auf. */
    public static function ceilToInt(string $wert): int
    {
        $wert = self::normalize($wert);
        if (self::cmp($wert, '0') < 0) {
            throw new \InvalidArgumentException('ceilToInt erwartet einen nicht-negativen Wert.');
        }
        if (!str_contains($wert, '.')) {
            return (int) $wert;
        }
        [$ganz, $nachkomma] = explode('.', $wert);
        $ganz = $ganz === '' ? '0' : $ganz;
        if (ltrim($nachkomma, '0') === '') {
            return (int) $ganz;
        }
        return (int) bcadd($ganz, '1', 0);
    }

    /** Kaufmännisch runden (ROUND_HALF_UP) für nicht-negative Werte. */
    public static function roundHalfUp(string $wert, int $stellen): string
    {
        $faktor = bcpow('10', (string) $stellen);
        $skaliert = bcmul($wert, $faktor, self::SCALE);
        $verschoben = bcadd($skaliert, '0.5', self::SCALE);
        $abgeschnitten = self::truncate($verschoben);
        return self::normalize(bcdiv($abgeschnitten, $faktor, $stellen));
    }

    public static function truncate(string $wert): string
    {
        $wert = self::normalize($wert);
        if (!str_contains($wert, '.')) {
            return $wert;
        }
        [$ganz] = explode('.', $wert);
        return $ganz === '' ? '0' : $ganz;
    }
}