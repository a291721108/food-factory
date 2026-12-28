<?php

namespace Tests\Unit;

use App\Support\Biscuit\NumberDisplay as N;
use PHPUnit\Framework\TestCase;

final class BiscuitNumberDisplayTest extends TestCase
{
    public function test_decimal_rounding_and_exact_inputs(): void
    {
        $this->assertSame('55000.00',N::decimal('55000.000'));
        $this->assertSame('100.00',N::decimal('99.995'));
        $this->assertSame('-12.35',N::decimal('-12.345'));
        $this->assertSame('0.00',N::decimal('-0.001'));
        $this->assertSame('1000000000000000.00',N::decimal('999999999999999.995'));
        $this->assertSame('未记录',N::decimal(null,'未记录'));
        $this->assertSame('600',N::quantity('600.000','pcs'));
        $this->assertSame('1.50',N::quantity('1.500','pcs'));
        $this->assertSame('5.1234',N::input('5.1234'));
        $this->assertSame('0.001',N::input('0.001'));
        $this->assertSame('5.12',N::input('5.1200'));
        $this->assertSame('',N::input(null));
    }

    public function test_grams_to_jin(): void
    {
        $this->assertSame('110.00',N::jin('55000.000'));
        $this->assertSame('1.00',N::jin('500.000'));
        $this->assertSame('0.00',N::jin('2.499'));
        $this->assertSame('0.01',N::jin('2.500'));
        $this->assertSame('1.51',N::jin('752.500'));
        $this->assertSame('-1.51',N::jin('-752.500'));
        $this->assertSame('—',N::jin(null));
    }
}
