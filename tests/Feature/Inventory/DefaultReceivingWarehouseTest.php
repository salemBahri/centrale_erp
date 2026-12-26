<?php

namespace Tests\Feature\Inventory;

use App\Actions\Settings\ChangeSetting;
use App\Domain\Inventory\Exceptions\InvalidWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Models\Inventory\Warehouse;
use App\Models\Setting;
use App\Models\User;
use App\Support\Inventory\DefaultReceivingWarehouse;
use App\Support\Settings\DatabaseSettings;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\WarehousesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefaultReceivingWarehouseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->seed(SettingsSeeder::class);
        $this->seed(WarehousesSeeder::class);
    }

    private function resolve(): Warehouse
    {
        return app(DefaultReceivingWarehouse::class)->get();
    }

    private function point(string $code): void
    {
        app(ChangeSetting::class)->handle($this->admin, 'default_receiving_warehouse', $code);
    }

    private function reasonOf(callable $call): string
    {
        try {
            $call();
        } catch (InvalidWarehouse $e) {
            return $e->context()['reason'];
        }

        $this->fail('Expected a refusal.');
    }

    public function test_it_is_the_main_warehouse_to_begin_with(): void
    {
        $this->assertSame('MAIN', $this->resolve()->code);
    }

    public function test_it_follows_the_setting(): void
    {
        Warehouse::factory()->create(['code' => 'DEPO2']);

        $this->point('depo2');

        $this->assertSame('DEPO2', $this->resolve()->code);
    }

    public function test_a_warehouse_that_does_not_exist_is_reported(): void
    {
        $this->point('NOPE');

        $this->assertSame('default_missing', $this->reasonOf(fn () => $this->resolve()));
    }

    public function test_a_warehouse_that_is_no_longer_in_use_is_reported(): void
    {
        Warehouse::factory()->inactive()->create(['code' => 'OLD1']);
        $this->point('OLD1');

        $this->assertSame('default_inactive', $this->reasonOf(fn () => $this->resolve()));
    }

    public function test_a_warehouse_that_does_not_hold_company_stock_is_refused(): void
    {
        foreach ([WarehouseKind::Quarantine, WarehouseKind::CustomerGoods] as $i => $kind) {
            Warehouse::factory()->ofKind($kind)->create(['code' => "KIND{$i}"]);
            $this->point("kind{$i}");

            $this->assertSame('default_wrong_kind', $this->reasonOf(fn () => $this->resolve()), $kind->value);
        }
    }

    public function test_a_missing_setting_is_reported_not_guessed(): void
    {
        Setting::where('key', 'default_receiving_warehouse')->delete();
        app(DatabaseSettings::class)->forget();

        $this->expectException(SettingMissing::class);

        $this->resolve();
    }
}
