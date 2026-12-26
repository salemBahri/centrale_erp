<?php

namespace Database\Factories\Core;

use App\Domain\Core\Parties\PartyKind;
use App\Models\Core\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Codes made here start with TST so they never collide with the codes the
 * application generates.
 *
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('TST-#####'),
            'name' => fake()->company(),
            'kind' => PartyKind::Company,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
