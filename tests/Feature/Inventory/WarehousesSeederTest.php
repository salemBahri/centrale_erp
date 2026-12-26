<?php

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Models\Inventory\Warehouse;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\WarehousesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehousesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_main_company_warehouse(): void
    {
        $this->seed(WarehousesSeeder::class);

        $main = Warehouse::sole();

        $this->assertSame('MAIN', $main->code);
        $this->assertSame('Dépôt principal', $main->name);
        $this->assertSame(WarehouseKind::Company, $main->kind);
        $this->assertTrue($main->is_active);
    }

    public function test_running_it_twice_does_not_duplicate(): void
    {
        $this->seed(WarehousesSeeder::class);
        $this->seed(WarehousesSeeder::class);

        $this->assertSame(1, Warehouse::count());
    }

    public function test_it_never_touches_a_warehouse_that_was_renamed_or_switched_off(): void
    {
        $this->seed(WarehousesSeeder::class);
        Warehouse::where('code', 'MAIN')->first()->update(['name' => 'المستودع الرئيسي', 'is_active' => false]);

        $this->seed(WarehousesSeeder::class);

        $main = Warehouse::where('code', 'MAIN')->sole();
        $this->assertSame('المستودع الرئيسي', $main->name);
        $this->assertFalse($main->is_active);
    }

    public function test_the_seeded_default_setting_points_at_the_seeded_warehouse(): void
    {
        $this->seed(SettingsSeeder::class);
        $this->seed(WarehousesSeeder::class);

        $code = Setting::where('key', 'default_receiving_warehouse')->value('value');

        $this->assertSame('MAIN', $code);
        $this->assertTrue(Warehouse::where('code', $code)->exists());
    }

    public function test_the_database_seeder_creates_the_warehouse_too(): void
    {
        config(['rabt.admin' => ['name' => 'Chef', 'email' => 'admin@rabt.test', 'password' => 'a-long-passphrase-123']]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, Warehouse::where('code', 'MAIN')->count());
    }
}
