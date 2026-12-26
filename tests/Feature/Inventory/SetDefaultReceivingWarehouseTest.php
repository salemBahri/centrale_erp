<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\SetDefaultReceivingWarehouse;
use App\Domain\Inventory\Exceptions\InvalidWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Models\AuditLog;
use App\Models\Inventory\Warehouse;
use App\Models\Setting;
use App\Models\User;
use App\Support\Inventory\DefaultReceivingWarehouse;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\WarehousesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetDefaultReceivingWarehouseTest extends TestCase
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

    private function set(Warehouse $warehouse, ?User $actor = null): Warehouse
    {
        return app(SetDefaultReceivingWarehouse::class)->handle($actor ?? $this->admin, $warehouse);
    }

    private function reasonOf(Warehouse $warehouse): string
    {
        try {
            $this->set($warehouse);
        } catch (InvalidWarehouse $e) {
            return $e->context()['reason'];
        }

        $this->fail('Expected a refusal.');
    }

    public function test_it_makes_a_company_warehouse_the_default(): void
    {
        $other = Warehouse::factory()->create(['code' => 'DEPO2']);

        $this->set($other);

        $this->assertSame('DEPO2', Setting::where('key', 'default_receiving_warehouse')->value('value'));
        $this->assertSame('DEPO2', app(DefaultReceivingWarehouse::class)->get()->code);
    }

    public function test_choosing_the_current_default_again_changes_nothing(): void
    {
        $this->set(Warehouse::where('code', 'MAIN')->sole());

        $this->assertSame(0, AuditLog::where('event', 'setting.changed')->count());
    }

    public function test_a_warehouse_that_is_no_longer_in_use_is_refused(): void
    {
        $this->assertSame('default_inactive', $this->reasonOf(Warehouse::factory()->inactive()->create(['code' => 'OLD1'])));
    }

    public function test_a_warehouse_that_does_not_hold_company_stock_is_refused(): void
    {
        $this->assertSame('default_wrong_kind', $this->reasonOf(Warehouse::factory()->ofKind(WarehouseKind::Quarantine)->create(['code' => 'QUA1'])));
        $this->assertSame('default_wrong_kind', $this->reasonOf(Warehouse::factory()->ofKind(WarehouseKind::CustomerGoods)->create(['code' => 'CUS1'])));

        $this->assertSame('MAIN', Setting::where('key', 'default_receiving_warehouse')->value('value'));
    }

    public function test_anyone_but_the_administrator_is_refused(): void
    {
        $other = Warehouse::factory()->create(['code' => 'DEPO2']);

        $this->expectException(AuthorizationException::class);

        $this->set($other, User::factory()->create());
    }

    public function test_the_change_is_recorded_with_the_old_and_new_value_and_who_made_it(): void
    {
        $other = Warehouse::factory()->create(['code' => 'DEPO2']);

        $this->set($other);

        $log = AuditLog::where('event', 'setting.changed')->sole();

        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame(['value' => 'MAIN'], $log->old_values);
        $this->assertSame(['value' => 'DEPO2'], $log->new_values);
    }

    public function test_the_former_default_can_be_switched_off_afterwards(): void
    {
        $other = Warehouse::factory()->create(['code' => 'DEPO2']);
        $main = Warehouse::where('code', 'MAIN')->sole();

        $this->set($other);

        app(\App\Actions\Inventory\UpdateWarehouse::class)->handle($this->admin, $main, $main->name, false);

        $this->assertFalse($main->fresh()->is_active);
    }
}
