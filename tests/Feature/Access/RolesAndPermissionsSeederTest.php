<?php

namespace Tests\Feature\Access;

use App\Domain\Shared\Permission;
use App\Models\User;
use App\Support\Access\RoleMatrix;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'rabt.admin.name' => 'Boss',
            'rabt.admin.email' => 'boss@rabt.test',
            'rabt.admin.password' => 'a-long-password-1',
        ]);
    }

    private function seedRoles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /** @return list<int> */
    private function counts(): array
    {
        return [
            Role::count(),
            PermissionModel::count(),
            DB::table('role_has_permissions')->count(),
        ];
    }

    public function test_it_creates_the_six_roles_and_one_permission_for_each_name_in_the_code(): void
    {
        $this->seedRoles();

        $this->assertEqualsCanonicalizing(RoleMatrix::roles(), Role::pluck('name')->all());
        $this->assertCount(6, Role::all());
        $this->assertEqualsCanonicalizing(
            RolesAndPermissionsSeeder::permissionNames(),
            PermissionModel::pluck('name')->all(),
        );
    }

    public function test_running_it_again_changes_nothing(): void
    {
        $this->seedRoles();
        $first = $this->counts();

        $this->seedRoles();

        $this->assertSame($first, $this->counts());
    }

    public function test_running_it_again_puts_back_what_was_taken_away_or_added_by_hand(): void
    {
        $this->seedRoles();

        $role = Role::findByName(RoleMatrix::ACCOUNTING, 'web');
        $role->givePermissionTo(Permission::STOCK_CORRECT);
        $role->revokePermissionTo(Permission::COSTS_VIEW);

        $this->seedRoles();

        $this->assertTrue($role->fresh()->hasPermissionTo(Permission::COSTS_VIEW));
        $this->assertFalse($role->fresh()->hasPermissionTo(Permission::STOCK_CORRECT));
    }

    public function test_the_matrix_only_names_permissions_that_exist_in_the_code(): void
    {
        $known = RolesAndPermissionsSeeder::permissionNames();

        foreach (RoleMatrix::all() as $role => $permissions) {
            $this->assertSame([], array_values(array_diff($permissions, $known)), "Unknown permission in role {$role}.");
            $this->assertSame($permissions, array_values(array_unique($permissions)), "Duplicate permission in role {$role}.");
        }
    }

    public function test_every_permission_in_the_code_is_held_by_at_least_one_role(): void
    {
        $held = array_unique(array_merge(...array_values(RoleMatrix::all())));

        $this->assertSame(
            [],
            array_values(array_diff(RolesAndPermissionsSeeder::permissionNames(), $held)),
            'A permission nobody holds: give it to a role or remove it.',
        );
    }

    public function test_costs_are_for_administration_and_accounting_only(): void
    {
        $this->assertEqualsCanonicalizing(
            [RoleMatrix::ADMINISTRATION, RoleMatrix::ACCOUNTING],
            RoleMatrix::holding(Permission::COSTS_VIEW),
        );
    }

    public function test_stock_corrections_and_consumption_overrides_are_for_the_stock_manager_only(): void
    {
        $this->assertSame([RoleMatrix::STOCK_MANAGER], RoleMatrix::holding(Permission::STOCK_CORRECT));
        $this->assertSame([RoleMatrix::STOCK_MANAGER], RoleMatrix::holding(Permission::OVERRIDES_CONSUMPTION));
    }

    public function test_settings_users_and_cancelling_after_the_start_are_for_administration_only(): void
    {
        foreach ([Permission::SETTINGS_MANAGE, Permission::USERS_MANAGE, Permission::ORDER_CANCEL_AFTER_START] as $permission) {
            $this->assertSame([RoleMatrix::ADMINISTRATION], RoleMatrix::holding($permission), $permission);
        }
    }

    public function test_planning_orders_is_for_the_production_manager_only(): void
    {
        $this->assertSame([RoleMatrix::PRODUCTION_MANAGER], RoleMatrix::holding(Permission::OF_PLAN));
    }

    public function test_a_user_holds_what_the_role_gives_and_nothing_else(): void
    {
        $this->seedRoles();

        $user = User::factory()->create();
        $user->assignRole(RoleMatrix::STOCK_MANAGER);

        $this->assertTrue(Gate::forUser($user)->allows(Permission::STOCK_CORRECT));
        $this->assertFalse(Gate::forUser($user)->allows(Permission::COSTS_VIEW));
        $this->assertFalse(Gate::forUser($user)->allows(Permission::OF_PLAN));
    }

    public function test_a_user_may_hold_several_roles(): void
    {
        $this->seedRoles();

        $user = User::factory()->create();
        $user->assignRole(RoleMatrix::SALES, RoleMatrix::ACCOUNTING);

        $this->assertTrue(Gate::forUser($user)->allows(Permission::QUOTE_MANAGE));
        $this->assertTrue(Gate::forUser($user)->allows(Permission::COSTS_VIEW));
        $this->assertFalse(Gate::forUser($user)->allows(Permission::STOCK_CORRECT));
    }

    public function test_the_first_administrator_gets_the_administration_role_once(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $admin = User::where('email', 'boss@rabt.test')->sole();

        $this->assertSame([RoleMatrix::ADMINISTRATION], $admin->getRoleNames()->all());
        $this->assertSame(1, User::count());
    }

    public function test_an_administrator_that_already_exists_gets_the_role_and_keeps_its_password(): void
    {
        $existing = User::factory()->create(['email' => 'boss@rabt.test', 'password' => 'keep-this-one-1234']);
        $hash = $existing->password;

        $this->seed(AdminUserSeeder::class);

        $existing->refresh();

        $this->assertTrue($existing->hasRole(RoleMatrix::ADMINISTRATION));
        $this->assertSame($hash, $existing->password);
    }

    public function test_no_code_decides_by_role_name(): void
    {
        // Assigning roles is allowed (user administration); deciding by role is not.
        $pattern = '/->(?:hasRole|hasAnyRole|hasAllRoles|hasExactRoles)\(|[\'"]role(?:_or_permission)?:|@role\b/';
        $offenders = [];

        foreach ([app_path(), base_path('routes')] as $folder) {
            foreach (File::allFiles($folder) as $file) {
                if (preg_match($pattern, $file->getContents())) {
                    $offenders[] = $file->getRelativePathname();
                }
            }
        }

        $this->assertSame([], $offenders, 'Check permissions, never roles.');
    }
}
