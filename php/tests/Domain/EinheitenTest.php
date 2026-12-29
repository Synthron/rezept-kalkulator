<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\Einheiten;
use App\Domain\Gruppe;
use PHPUnit\Framework\TestCase;

final class EinheitenTest extends TestCase
{
    public function testInBasis(): void
    {
        $this->assertSame('1000', Einheiten::inBasis('1', 'kg'));
        $this->assertSame('10', Einheiten::inBasis('1', 'cl'));
        $this->assertSame('1', Einheiten::inBasis('1', 'Stk'));
    }

    public function testGruppe(): void
    {
        $this->assertSame(Gruppe::MASSE, Einheiten::gruppe('kg'));
        $this->assertSame(Gruppe::VOLUMEN, Einheiten::gruppe('l'));
        $this->assertSame(Gruppe::STUECK, Einheiten::gruppe('Stk'));
    }

    public function testEinheitenDerGruppe(): void
    {
        $this->assertSame(['ml', 'cl', 'l'], Einheiten::einheitenDerGruppe('l'));
    }
}