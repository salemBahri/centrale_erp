<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory\Warehouses;

use App\Domain\Inventory\Exceptions\InvalidWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseName;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class WarehouseNameTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_it_is_trimmed(): void
    {
        $this->assertSame('Dépôt principal', WarehouseName::of('  Dépôt principal  ')->value);
    }

    public function test_any_language_is_accepted(): void
    {
        $this->assertSame('المستودع الرئيسي', WarehouseName::of('المستودع الرئيسي')->value);
    }

    public function test_it_cannot_be_empty(): void
    {
        foreach (['', '   '] as $bad) {
            $this->assertDomainError(InvalidWarehouse::CODE, fn () => WarehouseName::of($bad));
        }
    }

    public function test_it_cannot_be_longer_than_150_characters(): void
    {
        $this->assertSame(150, mb_strlen(WarehouseName::of(str_repeat('é', 150))->value));

        $this->assertDomainError(InvalidWarehouse::CODE, fn () => WarehouseName::of(str_repeat('é', 151)));
    }
}
