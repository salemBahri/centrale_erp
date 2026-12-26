<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Settings;

use App\Domain\Inventory\Enums\OverconsumptionPolicy;
use App\Domain\Sales\Enums\AdvancePlanningPolicy;
use App\Domain\Settings\SettingCatalog;
use App\Domain\Settings\SettingType;
use App\Domain\Shared\SettingKey;
use PHPUnit\Framework\TestCase;

final class SettingCatalogTest extends TestCase
{
    public function test_the_first_three_settings_come_first(): void
    {
        $keys = array_map(fn ($d) => $d->key, SettingCatalog::all());

        $this->assertSame([
            SettingKey::OVERCONSUMPTION_PERCENT,
            SettingKey::OVERCONSUMPTION_POLICY,
            SettingKey::ADVANCE_REQUIRED_FOR_PLANNING,
        ], array_slice($keys, 0, 3));
    }

    public function test_the_confirmed_defaults(): void
    {
        $this->assertSame('10', SettingCatalog::find('overconsumption_percent')->default);
        $this->assertSame('warn', SettingCatalog::find('advance_required_for_planning')->default);
    }

    public function test_the_overconsumption_threshold_is_a_non_negative_decimal(): void
    {
        $definition = SettingCatalog::find('overconsumption_percent');

        $this->assertSame(SettingType::Decimal, $definition->type);
        $this->assertSame('0', $definition->min);
    }

    public function test_choices_match_the_domain_enums_exactly(): void
    {
        $this->assertSame(
            array_map(fn ($c) => $c->value, OverconsumptionPolicy::cases()),
            SettingCatalog::find('overconsumption_policy')->options,
        );
        $this->assertSame(
            array_map(fn ($c) => $c->value, AdvancePlanningPolicy::cases()),
            SettingCatalog::find('advance_required_for_planning')->options,
        );
    }

    public function test_every_default_is_valid_for_its_own_definition(): void
    {
        foreach (SettingCatalog::all() as $definition) {
            $this->assertSame($definition->default, $definition->normalize($definition->default), $definition->key);
        }
    }

    public function test_keys_are_unique_and_unknown_keys_are_not_found(): void
    {
        $keys = array_map(fn ($d) => $d->key, SettingCatalog::all());

        $this->assertSame($keys, array_values(array_unique($keys)));
        $this->assertNull(SettingCatalog::find('nope'));
    }
}
