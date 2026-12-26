<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory\Warehouses;

use App\Domain\Inventory\Exceptions\InvalidWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseCode;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class WarehouseCodeTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_it_is_trimmed_and_put_in_capitals(): void
    {
        $this->assertSame('DEPO1', WarehouseCode::of(' depo1 ')->value);
        $this->assertSame('MAIN', WarehouseCode::of('MAIN')->value);
    }

    public function test_two_to_ten_letters_or_digits_are_accepted(): void
    {
        $this->assertSame('A1', WarehouseCode::of('a1')->value);
        $this->assertSame('ABCDEFGHI9', WarehouseCode::of('ABCDEFGHI9')->value);
    }

    public function test_anything_else_is_refused(): void
    {
        foreach (['', 'A', 'ABCDEFGHIJK', 'AB CD', 'AB-CD', 'AB_CD', 'مستودع', 'É1'] as $bad) {
            $this->assertDomainError(InvalidWarehouse::CODE, fn () => WarehouseCode::of($bad));
        }
    }

    public function test_the_refusal_says_which_code(): void
    {
        try {
            WarehouseCode::of('x');
            $this->fail('Expected a refusal.');
        } catch (InvalidWarehouse $e) {
            $this->assertSame('bad_code', $e->context()['reason']);
            $this->assertSame('x', $e->context()['code']);
        }
    }
}
