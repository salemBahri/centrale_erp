<?php

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Models\Inventory\Warehouse;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WarehousesTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('warehouses', ['id', 'code', 'name', 'kind', 'is_active', 'created_at', 'updated_at']));
    }

    public function test_the_kind_is_stored_as_text_and_read_back_as_the_enum(): void
    {
        $warehouse = Warehouse::factory()->ofKind(WarehouseKind::Quarantine)->create();

        $this->assertSame('quarantine', DB::table('warehouses')->where('id', $warehouse->id)->value('kind'));
        $this->assertSame(WarehouseKind::Quarantine, $warehouse->fresh()->kind);
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        Warehouse::factory()->create(['code' => 'DEPO1']);

        $this->expectException(QueryException::class);

        Warehouse::factory()->create(['code' => 'DEPO1']);
    }

    public function test_a_new_warehouse_is_in_use_by_default(): void
    {
        $this->assertTrue(Warehouse::factory()->create()->fresh()->is_active);
        $this->assertFalse(Warehouse::factory()->inactive()->create()->fresh()->is_active);
    }
}
