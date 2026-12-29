<?php

declare(strict_types=1);

namespace App\Domain;

use App\Core\Decimal;

class ZirkelbezugFehler extends \RuntimeException
{
}

class ReferenzFehler extends \RuntimeException
{
}

class EinheitenFehler extends \RuntimeException
{
}

final class PositionsKosten
{
    public function __construct(
        public readonly RezeptPosition $position,
        public readonly string $name,
        public readonly string $kosten,
    ) {
    }
}

final class RezeptKalkulation
{
    /** @param list<PositionsKosten> $positionen */
    public function __construct(
        public readonly Rezept $rezept,
        public readonly array $positionen,
        public readonly string $chargenkosten,
        public readonly string $preisProBasiseinheit,
    ) {
    }

    public function basiseinheit(): string
    {
        return Einheiten::basiseinheit($this->rezept->ausbeuteEinheit);
    }
}

final class VerpackungsKosten
{
    public function __construct(
        public readonly VerpackungsPosition $position,
        public readonly string $name,
        public readonly string $kosten,
    ) {
    }
}

final class EndproduktKalkulation
{
    /** @param list<VerpackungsKosten> $verpackung */
    public function __construct(
        public readonly Endprodukt $endprodukt,
        public readonly RezeptKalkulation $rezept,
        public readonly string $inhaltskosten,
        public readonly array $verpackung,
    ) {
    }

    public function verpackungskosten(): string
    {
        $summe = '0';
        foreach ($this->verpackung as $v) {
            $summe = Decimal::add($summe, $v->kosten);
        }
        return $summe;
    }

    public function herstellkosten(): string
    {
        return Decimal::add($this->inhaltskosten, $this->verpackungskosten());
    }
}

final class Bedarf
{
    /** @var array<int, string> */
    public array $artikel = [];

    /** @var array<int, string> */
    public array $rezepte = [];
}

final class EinkaufsPosition
{
    public function __construct(
        public readonly Artikel $artikel,
        public readonly string $mengeBasis,
    ) {
    }

    public function gebindeAnzahl(): int
    {
        $verhaeltnis = Decimal::div(
            $this->mengeBasis,
            Einheiten::inBasis($this->artikel->gebindeMenge, $this->artikel->gebindeEinheit)
        );
        $gerundet = Decimal::roundHalfUp($verhaeltnis, 9);
        return Decimal::ceilToInt($gerundet);
    }

    public function einkaufskosten(): string
    {
        return Decimal::mul((string) $this->gebindeAnzahl(), $this->artikel->gebindePreis);
    }

    public function verbrauchskosten(): string
    {
        return Decimal::mul($this->mengeBasis, Kalkulator::preisProBasiseinheit($this->artikel));
    }
}

final class Kalkulator
{
    /** @var array<int, Artikel> */
    private array $artikel = [];

    /** @var array<int, Rezept> */
    private array $rezepte = [];

    /** @var array<int, RezeptKalkulation> */
    private array $cache = [];

    /** @param list<Artikel> $artikel @param list<Rezept> $rezepte */
    public function __construct(array $artikel, array $rezepte)
    {
        foreach ($artikel as $a) {
            $this->artikel[$a->id] = $a;
        }
        foreach ($rezepte as $r) {
            $this->rezepte[$r->id] = $r;
        }
    }

    public static function preisProBasiseinheit(Artikel $artikel): string
    {
        return Decimal::div(
            $artikel->gebindePreis,
            Einheiten::inBasis($artikel->gebindeMenge, $artikel->gebindeEinheit)
        );
    }

    public function rezept(int $rezeptId): RezeptKalkulation
    {
        return $this->rezeptIntern($rezeptId, []);
    }

    public function endprodukt(Endprodukt $endprodukt): EndproduktKalkulation
    {
        $rezept = $this->rezept($endprodukt->rezeptId);
        $ausbeuteEinheit = $rezept->rezept->ausbeuteEinheit;
        if (Einheiten::gruppe($endprodukt->fuellmengeEinheit) !== Einheiten::gruppe($ausbeuteEinheit)) {
            throw new EinheitenFehler(
                "Endprodukt '{$endprodukt->name}': Füllmenge in '{$endprodukt->fuellmengeEinheit}' " .
                "passt nicht zur Ausbeute des Rezepts '{$rezept->rezept->name}' in '$ausbeuteEinheit'."
            );
        }

        $verpackung = [];
        foreach ($endprodukt->verpackung as $position) {
            $artikel = $this->holeArtikel($position->artikelId);
            if ($artikel->kategorie !== Kategorie::VERPACKUNG) {
                throw new \InvalidArgumentException(
                    "Endprodukt '{$endprodukt->name}': '{$artikel->name}' ist keine Verpackung."
                );
            }
            if (Einheiten::gruppe($artikel->gebindeEinheit) !== Gruppe::STUECK) {
                throw new EinheitenFehler(
                    "Endprodukt '{$endprodukt->name}': Verpackung '{$artikel->name}' muss in Stk eingekauft werden."
                );
            }
            $verpackung[] = new VerpackungsKosten(
                $position,
                $artikel->name,
                Decimal::mul($position->anzahl, self::preisProBasiseinheit($artikel)),
            );
        }

        return new EndproduktKalkulation(
            $endprodukt,
            $rezept,
            Decimal::mul(
                Einheiten::inBasis($endprodukt->fuellmenge, $endprodukt->fuellmengeEinheit),
                $rezept->preisProBasiseinheit
            ),
            $verpackung,
        );
    }

    /**
     * @param list<array{0: Endprodukt, 1: string}> $endprodukte
     * @param list<array{0: int, 1: string}> $rezepte
     */
    public function bedarf(array $endprodukte = [], array $rezepte = []): Bedarf
    {
        $bedarf = new Bedarf();
        foreach ($endprodukte as [$endprodukt, $anzahl]) {
            $this->endprodukt($endprodukt);
            $this->rezeptBedarf(
                $endprodukt->rezeptId,
                Decimal::mul($anzahl, Einheiten::inBasis($endprodukt->fuellmenge, $endprodukt->fuellmengeEinheit)),
                $bedarf
            );
            foreach ($endprodukt->verpackung as $position) {
                $this->addiere($bedarf->artikel, $position->artikelId, Decimal::mul($anzahl, $position->anzahl));
            }
        }
        foreach ($rezepte as [$rezeptId, $menge]) {
            $this->rezeptBedarf($rezeptId, $menge, $bedarf);
        }
        return $bedarf;
    }

    /** @return list<EinkaufsPosition> */
    public function einkaufsliste(Bedarf $bedarf): array
    {
        $positionen = [];
        foreach ($bedarf->artikel as $id => $menge) {
            $positionen[] = new EinkaufsPosition($this->holeArtikel($id), $menge);
        }
        usort($positionen, static function (EinkaufsPosition $a, EinkaufsPosition $b): int {
            $aZutat = $a->artikel->kategorie !== Kategorie::ZUTAT;
            $bZutat = $b->artikel->kategorie !== Kategorie::ZUTAT;
            return [$aZutat, mb_strtolower($a->artikel->name)] <=> [$bZutat, mb_strtolower($b->artikel->name)];
        });
        return $positionen;
    }

    private function rezeptBedarf(int $rezeptId, string $mengeBasis, Bedarf $bedarf): void
    {
        $rezept = $this->rezept($rezeptId)->rezept;
        $this->addiere($bedarf->rezepte, $rezeptId, $mengeBasis);
        $faktor = Decimal::div($mengeBasis, Einheiten::inBasis($rezept->ausbeuteMenge, $rezept->ausbeuteEinheit));
        foreach ($rezept->positionen as $position) {
            $menge = Decimal::mul(Einheiten::inBasis($position->menge, $position->einheit), $faktor);
            if ($position->artikelId !== null) {
                $this->addiere($bedarf->artikel, $position->artikelId, $menge);
            } else {
                $this->rezeptBedarf($position->zwischenproduktId, $menge, $bedarf);
            }
        }
    }

    /** @param list<int> $pfad */
    private function rezeptIntern(int $rezeptId, array $pfad): RezeptKalkulation
    {
        if (isset($this->cache[$rezeptId])) {
            return $this->cache[$rezeptId];
        }
        $rezept = $this->holeRezept($rezeptId);
        if (in_array($rezeptId, $pfad, true)) {
            $index = array_search($rezeptId, $pfad, true);
            $kreis = array_slice($pfad, $index);
            $kreis[] = $rezeptId;
            $namen = array_map(fn (int $id): string => $this->rezepte[$id]->name, $kreis);
            throw new ZirkelbezugFehler('Zirkelbezug: ' . implode(' → ', $namen));
        }

        $pfad[] = $rezeptId;
        $positionen = [];
        foreach ($rezept->positionen as $position) {
            $positionen[] = $this->position($rezept, $position, $pfad);
        }
        $chargenkosten = '0';
        foreach ($positionen as $p) {
            $chargenkosten = Decimal::add($chargenkosten, $p->kosten);
        }

        $ergebnis = new RezeptKalkulation(
            $rezept,
            $positionen,
            $chargenkosten,
            Decimal::div($chargenkosten, Einheiten::inBasis($rezept->ausbeuteMenge, $rezept->ausbeuteEinheit)),
        );
        $this->cache[$rezeptId] = $ergebnis;
        return $ergebnis;
    }

    /** @param list<int> $pfad */
    private function position(Rezept $rezept, RezeptPosition $position, array $pfad): PositionsKosten
    {
        if ($position->artikelId !== null) {
            $artikel = $this->holeArtikel($position->artikelId);
            $name = $artikel->name;
            $quellEinheit = $artikel->gebindeEinheit;
            $preis = self::preisProBasiseinheit($artikel);
        } else {
            $zwischen = $this->rezeptIntern($position->zwischenproduktId, $pfad);
            $name = $zwischen->rezept->name;
            $quellEinheit = $zwischen->rezept->ausbeuteEinheit;
            $preis = $zwischen->preisProBasiseinheit;
        }

        if (Einheiten::gruppe($position->einheit) !== Einheiten::gruppe($quellEinheit)) {
            throw new EinheitenFehler(
                "Rezept '{$rezept->name}', Position '$name': Einheit '{$position->einheit}' " .
                '(' . Einheiten::gruppe($position->einheit)->value . ") passt nicht zu '$quellEinheit' " .
                '(' . Einheiten::gruppe($quellEinheit)->value . ').'
            );
        }

        return new PositionsKosten(
            $position,
            $name,
            Decimal::mul(Einheiten::inBasis($position->menge, $position->einheit), $preis),
        );
    }

    private function holeArtikel(int $id): Artikel
    {
        return $this->artikel[$id] ?? throw new ReferenzFehler("Unbekannter Artikel (ID $id).");
    }

    private function holeRezept(int $id): Rezept
    {
        return $this->rezepte[$id] ?? throw new ReferenzFehler("Unbekanntes Rezept (ID $id).");
    }

    /** @param array<int, string> $ziel */
    private function addiere(array &$ziel, int $schluessel, string $menge): void
    {
        $ziel[$schluessel] = Decimal::add($ziel[$schluessel] ?? '0', $menge);
    }
}