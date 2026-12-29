<?php

declare(strict_types=1);

namespace App\Domain;

use App\Core\Decimal;

enum Gruppe: string
{
    case MASSE = 'Masse';
    case VOLUMEN = 'Volumen';
    case STUECK = 'Stück';
}

final class Einheiten
{
    public const BASISEINHEIT = [
        'Masse'   => 'g',
        'Volumen' => 'ml',
        'Stück'   => 'Stk',
    ];

    /** @var array<string, array{0: string, 1: string}> Einheit => [Gruppe, Faktor] */
    private const EINHEITEN = [
        'g'   => ['Masse', '1'],
        'kg'  => ['Masse', '1000'],
        'ml'  => ['Volumen', '1'],
        'cl'  => ['Volumen', '10'],
        'l'   => ['Volumen', '1000'],
        'Stk' => ['Stück', '1'],
    ];

    public const EINHEITEN_LISTE = ['g', 'kg', 'ml', 'cl', 'l', 'Stk'];

    public static function gruppe(string $einheit): Gruppe
    {
        $eintrag = self::EINHEITEN[$einheit] ?? null;
        if ($eintrag === null) {
            throw new \InvalidArgumentException(
                "Unbekannte Einheit '$einheit'. Erlaubt: " . implode(', ', self::EINHEITEN_LISTE)
            );
        }
        return Gruppe::from($eintrag[0]);
    }

    public static function basiseinheit(string $einheit): string
    {
        return self::BASISEINHEIT[self::gruppe($einheit)->value];
    }

    /** @return list<string> Alle Einheiten derselben Gruppe, von klein nach groß. */
    public static function einheitenDerGruppe(string $einheit): array
    {
        $ziel = self::gruppe($einheit);
        $ergebnis = [];
        foreach (self::EINHEITEN as $e => [$g, $faktor]) {
            if ($g === $ziel->value) {
                $ergebnis[$e] = $faktor;
            }
        }
        asort($ergebnis, SORT_NUMERIC);
        return array_keys($ergebnis);
    }

    public static function inBasis(string $menge, string $einheit): string
    {
        $faktor = self::EINHEITEN[$einheit][1] ?? null;
        if ($faktor === null) {
            throw new \InvalidArgumentException("Unbekannte Einheit '$einheit'.");
        }
        return Decimal::mul($menge, $faktor);
    }
}