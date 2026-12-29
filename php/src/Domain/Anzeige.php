<?php

declare(strict_types=1);

namespace App\Domain;

use App\Core\Decimal;

final class Anzeige
{
    private const ANZEIGEEINHEIT = [
        'Masse'   => 'kg',
        'Volumen' => 'l',
        'Stück'   => 'Stk',
    ];

    public static function euro(string $betrag, int $maxStellen = 2): string
    {
        $gerundet = Decimal::roundHalfUp($betrag, $maxStellen);
        $gerundet = self::mitNachkommastellen($gerundet, $maxStellen);
        [$ganz, $nachkomma] = explode('.', $gerundet);
        $nachkomma = substr($nachkomma, 0, 2) . rtrim(substr($nachkomma, 2), '0');
        return self::deutsch(self::gruppiere($ganz) . '.' . $nachkomma) . ' €';
    }

    public static function einzelpreis(string $betrag): string
    {
        if (Decimal::isZero($betrag) || Decimal::cmp(Decimal::abs($betrag), '0.1') >= 0) {
            return self::euro($betrag);
        }
        return self::euro($betrag, min(6, 1 - self::adjusted($betrag)));
    }

    public static function zahl(string $wert): string
    {
        $wert = Decimal::normalize($wert);
        $negativ = str_starts_with($wert, '-');
        if ($negativ) {
            $wert = substr($wert, 1);
        }
        [$ganz, $nachkomma] = array_pad(explode('.', $wert, 2), 2, '');
        $nachkomma = rtrim($nachkomma, '0');
        $text = self::gruppiere($ganz);
        if ($nachkomma !== '') {
            $text .= '.' . $nachkomma;
        }
        if ($negativ) {
            $text = '-' . $text;
        }
        return self::deutsch($text);
    }

    public static function mengeText(string $mengeBasis, string $einheit): string
    {
        $anzeigeeinheit = self::ANZEIGEEINHEIT[Einheiten::gruppe($einheit)->value];
        $wert = Decimal::div($mengeBasis, Einheiten::inBasis('1', $anzeigeeinheit));
        if (Decimal::cmp($wert, '1') < 0) {
            $anzeigeeinheit = Einheiten::basiseinheit($einheit);
            $wert = $mengeBasis;
        }
        return self::zahl(Decimal::roundHalfUp($wert, 3)) . ' ' . $anzeigeeinheit;
    }

    /** @return array{0: string, 1: string} */
    public static function preisJeAnzeigeeinheit(string $preisProBasis, string $einheit): array
    {
        $anzeigeeinheit = self::ANZEIGEEINHEIT[Einheiten::gruppe($einheit)->value];
        return [Decimal::mul($preisProBasis, Einheiten::inBasis('1', $anzeigeeinheit)), $anzeigeeinheit];
    }

    /** @return list<array{0: string, 1: string}> */
    public static function preiseJeEinheit(string $preisProBasis, string $einheit): array
    {
        $ergebnis = [];
        foreach (Einheiten::einheitenDerGruppe($einheit) as $e) {
            $ergebnis[] = [Decimal::mul($preisProBasis, Einheiten::inBasis('1', $e)), $e];
        }
        return $ergebnis;
    }

    public static function preisText(string $preisProBasis, string $einheit): string
    {
        return self::einzelpreis(Decimal::mul($preisProBasis, Einheiten::inBasis('1', $einheit))) . '/' . $einheit;
    }

    private static function deutsch(string $text): string
    {
        return strtr($text, ['.' => ',', ',' => '.']);
    }

    private static function gruppiere(string $ganz): string
    {
        $negativ = str_starts_with($ganz, '-');
        if ($negativ) {
            $ganz = substr($ganz, 1);
        }
        $teile = [];
        for ($i = strlen($ganz); $i > 0; $i -= 3) {
            $teile[] = substr($ganz, max(0, $i - 3), $i - max(0, $i - 3));
        }
        $ergebnis = implode(',', array_reverse($teile));
        return $negativ ? '-' . $ergebnis : $ergebnis;
    }

    private static function mitNachkommastellen(string $wert, int $stellen): string
    {
        [$ganz, $nachkomma] = array_pad(explode('.', $wert, 2), 2, '');
        return $ganz . '.' . str_pad($nachkomma, $stellen, '0');
    }

    private static function adjusted(string $wert): int
    {
        $wert = Decimal::normalize($wert);
        if (Decimal::isZero($wert)) {
            return 0;
        }
        $wert = ltrim($wert, '-');
        if (str_contains($wert, '.')) {
            [$ganz, $nachkomma] = explode('.', $wert);
            if ($ganz !== '' && $ganz !== '0') {
                return strlen($ganz) - 1;
            }
            $fuehrendeNullen = strlen($nachkomma) - strlen(ltrim($nachkomma, '0'));
            return -$fuehrendeNullen - 1;
        }
        return strlen($wert) - 1;
    }
}