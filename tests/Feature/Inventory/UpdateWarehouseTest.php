<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\UpdateWarehouse;
use App\Actions\Settings\ChangeSetting;
use App\Domain\Inventory\Exceptions\InvalidWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Models\AuditLog;
use App\Models\Inventory\Warehouse;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\WarehousesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateWarehouseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Warehouse $depot;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->seed(SettingsSeeder::class);
        $this->seed(WarehousesSeeder::class);

        $this->depot = Warehouse::factory()->create(['code' => 'DEPO1', 'name' => 'Dépôt un', 'kind' => WarehouseKind::Quarantine]);
    }

    private function update(Warehouse $warehouse, string $name, bool $active = true, ?User $actor = null): Warehouse
    {
        return app(UpdateWarehouse::class)->handle($actor ?? $this->admin, $warehouse, $name, $active);
    }

    public function test_it_renames_and_deactivates(): void
    {
        $this->update($this->depot, '  Nouveau nom ', false);

        $fresh = $this->depot->fresh();

        $this->assertSame('Nouveau nom', $fresh->name);
        $this->assertFalse($fresh->is_active);
    }

    public function test_the_code_and_the_kind_stay_as_they_were(): void
    {
        $this->update($this->depot, 'Autre');

        $fresh = $this->depot->fresh();

        $this->assertSame('DEPO1', $fresh->code);
        $this->assertSame(WarehouseKind::Quarantine, $fresh->kind);
    }

    public function test_the_default_receiving_warehouse_cannot_be_deactivated(): void
    {
        $main = Warehouse::where('code', 'MAIN')->sole();

        try {
            $this->update($main, $main->name, false);
            $this->fail('Expected a refusal.');
        } catch (InvalidWarehouse $e) {
            $this->assertSame('is_default', $e->context()['reason']);
            $this->assertTrue($main->fresh()->is_active);
        }
    }

    public function test_it_can_be_deactivated_once_another_warehouse_is_the_default(): void
    {
        $other = Warehouse::factory()->create(['code' => 'DEPO2']);
        app(ChangeSetting::class)->handle($this->admin, 'default_receiving_warehouse', 'depo2');

        $main = Warehouse::where('code', 'MAIN')->sole();
        $this->update($main, $main->name, false);

        $this->assertFalse($main->fresh()->is_active);
        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_the_default_can_be_renamed_and_stay_active(): void
    {
        $main = Warehouse::where('code', 'MAIN')->sole();

        $this->update($main, 'Dépôt central', true);

        $this->assertSame('Dépôt central', $main->fresh()->name);
    }

    public function test_anyone_but_the_administrator_is_refused_and_nothing_changes(): void
    {
        try {
            $this->update($this->depot, 'Hacked', false, User::factory()->create());
            $this->fail('Expected a refusal.');
        } catch (AuthorizationException) {
            $this->assertSame('Dépôt un', $this->depot->fresh()->name);
            $this->assertTrue($this->depot->fresh()->is_active);
        }
    }

    public function test_an_empty_name_is_refused_and_nothing_changes(): void
    {
        $this->expectException(InvalidWarehouse::class);

        try {
            $this->update($this->depot, '   ');
        } finally {
            $this->assertSame('Dépôt un', $this->depot->fresh()->name);
        }
    }

    public function test_the_audit_trail_shows_only_what_changed(): void
    {
        $this->update($this->depot, 'Dépôt un', false);

        $log = AuditLog::forSubject($this->depot)->where('event', 'updated')->sole();

        $this->assertSame(['is_active'], array_keys($log->old_values));
        $this->assertSame(['is_active'], array_keys($log->new_values));
        $this->assertEquals(1, $log->old_values['is_active']);
        $this->assertEquals(0, $log->new_values['is_active']);
    }

    public function test_saving_without_a_change_leaves_no_trace(): void
    {
        $this->update($this->depot, 'Dépôt un', true);

        $this->assertSame(0, AuditLog::forSubject($this->depot)->where('event', 'updated')->count());
    }
}
