<?php

namespace Database\Factories\Core;

use App\Models\Core\Department;
use App\Models\Core\Operation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Operation> */
class OperationFactory extends Factory
{
    protected $model = Operation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'code' => strtoupper(fake()->unique()->bothify('O###??')),
            'names' => ['fr' => $name, 'en' => $name],
            'department_id' => Department::factory(),
            'default_work_center_id' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
