<?php

namespace Database\Factories\Core;

use App\Models\Core\Department;
use App\Models\Core\WorkCenter;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkCenter> */
class WorkCenterFactory extends Factory
{
    protected $model = WorkCenter::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'code' => strtoupper(fake()->unique()->bothify('W###??')),
            'department_id' => Department::factory(),
            'names' => ['fr' => $name, 'en' => $name],
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
