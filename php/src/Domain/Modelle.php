<?php

declare(strict_types=1);

namespace App\Domain;

use App\Core\Decimal;

enum Kategorie: string
{
    case ZUTAT = 'zutat';
    case VERPACKUNG = 'verpackung';
}

final class Artikel
{
    public readonly ?int $id;
    public readonly string $name;
    public readonly Kategorie $kategorie;
    public readonly string $gebindeMenge;
    public readonly string $gebindeEinheit;
    public readonly string $gebindePreis;
    public readonly string $lieferant;
    public readonly string $notiz;

    public function __construct(
        ?int $id,
        string $name,
        Kategorie|string $kategorie,
        string $gebindeMenge,
        string $gebindeEinheit,
        string $gebindePreis,
        string $lieferant = '',
        string $notiz = '',
    ) {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Name darf nicht leer sein.');
        }
        $kategorie = $kategorie instanceof Kategorie
            ? $kategorie
            : (Kategorie::tryFrom($kategorie)
                ?? throw new \InvalidArgumentException("Unbekannte Kategorie '$kategorie'."));
        Einheiten::gruppe($gebindeEinheit);
        $gebindeMenge = Decimal::requirePositive(Decimal::parse($gebindeMenge), 'Gebindegröße');
        $gebindePreis = Decimal::requirePositive(Decimal::parse($gebindePreis), 'Gebindepreis', true);

        $this->id = $id;
        $this->name = $name;
        $this->kategorie = $kategorie;
        $this->gebindeMenge = $gebindeMenge;
        $this->gebindeEinheit = $gebindeEinheit;
        $this->gebindePreis = $gebindePreis;
        $this->lieferant = trim($lieferant);
        $this->notiz = trim($notiz);
    }
}

final class RezeptPosition
{
    public readonly string $menge;
    public readonly string $einheit;
    public readonly ?int $artikelId;
    public readonly ?int $zwischenproduktId;

    public function __construct(
        string $menge,
        string $einheit,
        ?int $artikelId = null,
        ?int $zwischenproduktId = null,
    ) {
        if (($artikelId === null) === ($zwischenproduktId === null)) {
            throw new \InvalidArgumentException('Eine Rezeptposition braucht genau einen Artikel oder ein Zwischenprodukt.');
        }
        Einheiten::gruppe($einheit);
        $this->menge = Decimal::requirePositive(Decimal::parse($menge), 'Menge');
        $this->einheit = $einheit;
        $this->artikelId = $artikelId;
        $this->zwischenproduktId = $zwischenproduktId;
    }
}

final class Rezept
{
    public readonly ?int $id;
    public readonly string $name;
    public readonly string $ausbeuteMenge;
    public readonly string $ausbeuteEinheit;
    /** @var list<RezeptPosition> */
    public readonly array $positionen;
    public readonly string $notiz;

    /** @param list<RezeptPosition> $positionen */
    public function __construct(
        ?int $id,
        string $name,
        string $ausbeuteMenge,
        string $ausbeuteEinheit,
        array $positionen = [],
        string $notiz = '',
    ) {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Name darf nicht leer sein.');
        }
        Einheiten::gruppe($ausbeuteEinheit);
        $this->id = $id;
        $this->name = $name;
        $this->ausbeuteMenge = Decimal::requirePositive(Decimal::parse($ausbeuteMenge), 'Ausbeute');
        $this->ausbeuteEinheit = $ausbeuteEinheit;
        $this->positionen = array_values($positionen);
        $this->notiz = trim($notiz);
    }
}

final class VerpackungsPosition
{
    public readonly int $artikelId;
    public readonly string $anzahl;

    public function __construct(int $artikelId, string $anzahl = '1')
    {
        $this->artikelId = $artikelId;
        $this->anzahl = Decimal::requirePositive(Decimal::parse($anzahl), 'Anzahl');
    }
}

final class Endprodukt
{
    public readonly ?int $id;
    public readonly string $name;
    public readonly int $rezeptId;
    public readonly string $fuellmenge;
    public readonly string $fuellmengeEinheit;
    /** @var list<VerpackungsPosition> */
    public readonly array $verpackung;

    /** @param list<VerpackungsPosition> $verpackung */
    public function __construct(
        ?int $id,
        string $name,
        int $rezeptId,
        string $fuellmenge,
        string $fuellmengeEinheit,
        array $verpackung = [],
    ) {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Name darf nicht leer sein.');
        }
        Einheiten::gruppe($fuellmengeEinheit);
        $this->id = $id;
        $this->name = $name;
        $this->rezeptId = $rezeptId;
        $this->fuellmenge = Decimal::requirePositive(Decimal::parse($fuellmenge), 'Füllmenge');
        $this->fuellmengeEinheit = $fuellmengeEinheit;
        $this->verpackung = array_values($verpackung);
    }
}