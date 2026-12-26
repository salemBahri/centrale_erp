<?php

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\Items\ItemType;
use App\Models\Inventory\Item;
use Database\Seeders\UnitsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ItemsTableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UnitsSeeder::class);
    }

    public function test_the_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('items', [
            'id', 'code', 'type', 'unit_id', 'names', 'can_be_purchased', 'can_be_sold',
            'tracks_stock', 'sale_price', 'standard_cost', 'is_active', 'created_at', 'updated_at',
        ]));
    }

    public function test_the_type_is_stored_as_text_and_read_back_as_the_enum(): void
    {
        $item = Item::factory()->create(['type' => ItemType::Fabric]);

        $this->assertSame('fabric', DB::table('items')->where('id', $item->id)->value('type'));
        $this->assertSame(ItemType::Fabric, $item->fresh()->type);
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        Item::factory()->create(['code' => 'FAB-00001']);

        $this->expectException(QueryException::class);

        Item::factory()->create(['code' => 'FAB-00001']);
    }

    public function test_a_unit_that_items_use_cannot_be_deleted(): void
    {
        $item = Item::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('units')->where('id', $item->unit_id)->delete();
    }

    public function test_prices_keep_three_decimals_and_can_be_unknown(): void
    {
        $item = Item::factory()->create(['sale_price' => '12.5', 'standard_cost' => null])->fresh();

        $this->assertSame('12.500', $item->sale_price);
        $this->assertNull($item->standard_cost);
    }

    public function test_names_are_stored_by_language(): void
    {
        $item = Item::factory()->create(['names' => ['ar' => 'مخمل', 'fr' => 'Velours']])->fresh();

        $this->assertSame(['ar' => 'مخمل', 'fr' => 'Velours'], $item->names);
    }

    public function test_the_unit_is_reachable_from_the_item(): void
    {
        $item = Item::factory()->create();

        $this->assertSame('pce', $item->unit->code);
    }

    public function test_the_display_name_follows_the_language(): void
    {
        $item = Item::factory()->create(['names' => ['ar' => 'مخمل', 'fr' => 'Velours']]);

        $this->assertSame('مخمل', $item->displayName('ar'));
        $this->assertSame('Velours', $item->displayName('en'));

        app()->setLocale('ar');
        $this->assertSame('مخمل', $item->displayName());
    }
}
