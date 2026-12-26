<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Settings;

use App\Domain\Inventory\Warehouses\WarehouseCode;
use App\Domain\Settings\SettingCatalog;
use App\Domain\Settings\SettingType;
use App\Domain\Shared\Exceptions\InvalidSettingValue;
use App\Domain\Shared\SettingKey;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class DefaultWarehouseSettingTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_the_default_receiving_warehouse_is_a_setting_that_starts_at_main(): void
    {
        $definition = SettingCatalog::find(SettingKey::DEFAULT_RECEIVING_WAREHOUSE);

        $this->assertNotNull($definition);
        $this->assertSame('default_receiving_warehouse', $definition->key);
        $this->assertSame(SettingType::Text, $definition->type);
        $this->assertSame('MAIN', $definition->default);
        $this->assertSame(WarehouseCode::PATTERN, $definition->pattern);
    }

    public function test_it_accepts_a_warehouse_code_in_any_case_and_stores_capitals(): void
    {
        $definition = SettingCatalog::find(SettingKey::DEFAULT_RECEIVING_WAREHOUSE);

        $this->assertSame('DEPO2', $definition->normalize(' depo2 '));
    }

    public function test_it_refuses_what_is_not_a_warehouse_code(): void
    {
        $definition = SettingCatalog::find(SettingKey::DEFAULT_RECEIVING_WAREHOUSE);

        foreach (['', 'A', 'two words', 'TOO-LONG-CODE'] as $bad) {
            $this->assertDomainError(InvalidSettingValue::CODE, fn () => $definition->normalize($bad));
        }
    }
}
