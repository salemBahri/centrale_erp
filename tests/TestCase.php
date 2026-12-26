<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\Support\TestDatabaseGuard;

abstract class TestCase extends BaseTestCase
{
    /**
     * Runs right after the application boots and BEFORE any trait such as
     * RefreshDatabase touches the database.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $connection = config('database.default');

        TestDatabaseGuard::assertSafe(
            (string) config("database.connections.{$connection}.driver"),
            (string) config("database.connections.{$connection}.database"),
        );
    }

    /** A user holding a role of App\Support\Access\RoleMatrix, with the real matrix behind it. */
    protected function userWithRole(string $role, array $attributes = []): User
    {
        $this->seedRolesOnce();

        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user->fresh();
    }

    /** The same user, holding everything it held except one permission. */
    protected function withoutPermission(User $user, string $permission): User
    {
        $this->seedRolesOnce();

        $kept = $user->getAllPermissions()
            ->pluck('name')
            ->reject(fn (string $name): bool => $name === $permission)
            ->values()
            ->all();

        $role = Role::create(['name' => 'test-'.Str::random(8), 'guard_name' => 'web']);
        $role->syncPermissions($kept);
        $user->syncRoles([$role]);

        return $user->fresh();
    }

    private function seedRolesOnce(): void
    {
        if (Role::query()->doesntExist()) {
            $this->seed(RolesAndPermissionsSeeder::class);
        }
    }
}
