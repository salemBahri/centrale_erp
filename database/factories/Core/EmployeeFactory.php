<?php

namespace Database\Factories\Core;

use App\Models\Core\Department;
use App\Models\Core\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Employee> */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => 'EMP-' . fake()->unique()->numerify('9####'),
            'name' => fake()->name(),
            'department_id' => Department::factory(),
            'user_id' => null,
            'phone' => null,
            'job_title' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
