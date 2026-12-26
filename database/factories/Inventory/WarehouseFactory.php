<?php

namespace Database\Factories\Inventory;

use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Models\Inventory\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Warehouse> */
class WarehouseFactory extends Factory
{
    protected $model = Warehouse::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('WH????')),
            'name' => fake()->words(2, true),
            'kind' => WarehouseKind::Company,
            'is_active' => true,
        ];
    }

    public function ofKind(WarehouseKind $kind): static
    {
        return $this->state(fn () => ['kind' => $kind]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
