<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\Anzeige;
use PHPUnit\Framework\TestCase;

final class AnzeigeTest extends TestCase
{
    public function testEuro(): void
    {
        $this->assertSame('4,20 €', Anzeige::euro('4.2'));
        $this->assertSame('1.234,50 €', Anzeige::euro('1234.5'));
    }

    public function testZahl(): void
    {
        $this->assertSame('0,5', Anzeige::zahl('0.5'));
        $this->assertSame('2.500', Anzeige::zahl('2500'));
    }

    public function testPreisText(): void
    {
        $this->assertSame('2,10 €/l', Anzeige::preisText('0.0021', 'l'));
    }
}