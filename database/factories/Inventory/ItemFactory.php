<?php

namespace Database\Factories\Inventory;

use App\Domain\Inventory\Items\ItemType;
use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Needs the units: run UnitsSeeder first. Codes made here start with TST so
 * they never collide with the codes the application generates.
 *
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    protected $model = Item::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('TST-#####'),
            'type' => ItemType::RawMaterial,
            'unit_id' => UnitOfMeasure::where('code', 'pce')->value('id'),
            'names' => ['fr' => fake()->words(2, true)],
            'can_be_purchased' => true,
            'can_be_sold' => false,
            'tracks_stock' => true,
            'sale_price' => null,
            'standard_cost' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
