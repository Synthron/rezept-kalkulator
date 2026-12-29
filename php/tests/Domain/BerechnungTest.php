<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\Artikel;
use App\Domain\Kalkulator;
use App\Domain\Kategorie;
use App\Domain\Rezept;
use App\Domain\RezeptPosition;
use PHPUnit\Framework\TestCase;

final class BerechnungTest extends TestCase
{
    public function testReferenzbeispiel(): void
    {
        $orangen = new Artikel(1, 'Orangen', Kategorie::ZUTAT, '10', 'kg', '15');
        $zucker = new Artikel(2, 'Zucker', Kategorie::ZUTAT, '1', 'kg', '1.20');
        $alkohol = new Artikel(3, 'Alkohol 96%', Kategorie::ZUTAT, '1', 'l', '25');
        $wasser = new Artikel(4, 'Wasser', Kategorie::ZUTAT, '1', 'l', '0');

        $sirup = new Rezept(1, 'Orangensirup', '2', 'l', [
            new RezeptPosition('2', 'kg', artikelId: 1),
            new RezeptPosition('1', 'kg', artikelId: 2),
            new RezeptPosition('1', 'l', artikelId: 4),
        ]);
        $likoer = new Rezept(2, 'Orangenlikör', '1', 'l', [
            new RezeptPosition('0.3', 'l', artikelId: 3),
            new RezeptPosition('0.6', 'l', zwischenproduktId: 1),
            new RezeptPosition('0.1', 'l', artikelId: 4),
        ]);

        $kalkulator = new Kalkulator([$orangen, $zucker, $alkohol, $wasser], [$sirup, $likoer]);

        $sirupKalk = $kalkulator->rezept(1);
        $this->assertSame('4.2', $sirupKalk->chargenkosten);
        $this->assertSame('0.0021', $sirupKalk->preisProBasiseinheit);

        $likoerKalk = $kalkulator->rezept(2);
        $this->assertSame('8.76', $likoerKalk->chargenkosten);
        $this->assertSame('0.00876', $likoerKalk->preisProBasiseinheit);
    }
}