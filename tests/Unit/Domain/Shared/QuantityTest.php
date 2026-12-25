<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Exceptions\InvalidUnit;
use App\Domain\Shared\Exceptions\RoundingRequired;
use App\Domain\Shared\Exceptions\UnitMismatch;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Shared\Support\HalfUpRounding;

final class QuantityTest extends TestCase
{
    private function m(string $v): Quantity
    {
        return Quantity::of($v, new Unit('m'));
    }

    public function test_normalizes_to_four_decimals(): void
    {
        $this->assertSame('12.0000', $this->m('12')->value());
        $this->assertSame('12.5000', $this->m('12.5')->value());
    }

    public function test_unit_code_is_normalized_and_validated(): void
    {
        $this->assertSame('m', (new Unit(' M '))->code);

        $this->expectException(InvalidUnit::class);

        new Unit('');
    }

    public function test_reserve_12_consume_10_leaves_2(): void
    {
        $this->assertSame('2.0000', $this->m('12')->subtract($this->m('10'))->value());
    }

    public function test_adding_different_units_is_rejected(): void
    {
        try {
            $this->m('1')->add(Quantity::of('1', new Unit('kg')));
            $this->fail('Expected UnitMismatch.');
        } catch (UnitMismatch $e) {
            $this->assertSame('UNIT_MISMATCH', $e->errorCode());
        }
    }

    public function test_comparing_different_units_is_rejected(): void
    {
        $this->expectException(UnitMismatch::class);

        $this->m('1')->isGreaterThan(Quantity::of('1', new Unit('kg')));
    }

    public function test_signs_and_zero(): void
    {
        $this->assertTrue($this->m('0')->isZero());
        $this->assertTrue($this->m('-0.0001')->isNegative());
        $this->assertTrue($this->m('0.0001')->isPositive());
        $this->assertSame('0.0000', $this->m('3')->subtract($this->m('3'))->value());
    }

    public function test_ordering(): void
    {
        $this->assertTrue($this->m('10')->isGreaterThan($this->m('2')));
        $this->assertTrue($this->m('2')->isLessThan($this->m('10')));
        $this->assertTrue($this->m('2')->equals($this->m('2.0000')));
    }

    public function test_extra_precision_requires_a_strategy(): void
    {
        $this->expectException(RoundingRequired::class);

        $this->m('1.00005');
    }

    public function test_multiply_exact_and_with_strategy(): void
    {
        $this->assertSame('7.5000', $this->m('3')->multiply('2.5')->value());
        $this->assertSame('0.5001', $this->m('1.0001')->multiply('0.5', new HalfUpRounding())->value());
    }

    public function test_operations_do_not_mutate_the_original(): void
    {
        $a = $this->m('5');
        $a->add($this->m('1'));

        $this->assertSame('5.0000', $a->value());
    }
}
