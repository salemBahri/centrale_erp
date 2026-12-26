<?php

namespace Tests\Feature\Core;

use App\Models\Core\Department;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_the_four_departments(): void
    {
        $this->seed(DepartmentsSeeder::class);

        $this->assertEqualsCanonicalizing(['WOOD', 'SEWING', 'CUTTING', 'UPHOLSTERY'], Department::pluck('code')->all());
        $this->assertSame(0, Department::where('is_active', false)->count());
    }

    public function test_running_it_again_duplicates_nothing_and_keeps_changes(): void
    {
        $this->seed(DepartmentsSeeder::class);
        Department::where('code', 'WOOD')->update(['names' => json_encode(['en' => 'Carpentry']), 'is_active' => false]);

        $this->seed(DepartmentsSeeder::class);

        $this->assertSame(4, Department::count());
        $wood = Department::where('code', 'WOOD')->sole();
        $this->assertSame(['en' => 'Carpentry'], $wood->names);
        $this->assertFalse($wood->is_active);
    }
}
