<?php

namespace Tests\Feature\Core;

use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;
use App\Support\Units\UnitUsage;
use Database\Seeders\UnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitUsageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_unit_nothing_uses_is_used_by_nobody(): void
    {
        $this->seed(UnitsSeeder::class);

        $usage = app(UnitUsage::class);

        foreach (UnitOfMeasure::all() as $unit) {
            $this->assertSame(0, $usage->total($unit), $unit->code);
        }
    }

    public function test_items_count_towards_the_use_of_their_unit_only(): void
    {
        $this->seed(UnitsSeeder::class);
        $pce = UnitOfMeasure::where('code', 'pce')->sole();
        $kg = UnitOfMeasure::where('code', 'kg')->sole();

        Item::factory()->count(3)->create();

        $usage = app(UnitUsage::class);

        $this->assertSame(3, $usage->itemCount($pce));
        $this->assertSame(3, $usage->total($pce));
        $this->assertSame(0, $usage->total($kg));
    }
}
