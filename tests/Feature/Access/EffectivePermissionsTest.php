<?php

namespace Tests\Feature\Access;

use App\Domain\Shared\Permission;
use App\Models\User;
use App\Support\Access\EffectivePermissions;
use App\Support\Access\RoleMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EffectivePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_nobody_signed_in_holds_nothing(): void
    {
        $this->assertSame([], EffectivePermissions::for(null));
    }

    public function test_a_user_without_a_role_holds_nothing(): void
    {
        $this->assertSame([], EffectivePermissions::for(User::factory()->create()));
    }

    public function test_each_role_gives_exactly_the_permissions_of_the_matrix(): void
    {
        foreach (RoleMatrix::all() as $role => $permissions) {
            $this->assertEqualsCanonicalizing(
                $permissions,
                EffectivePermissions::for($this->userWithRole($role)),
                $role,
            );
        }
    }

    public function test_a_user_with_several_roles_holds_what_they_give_together_once(): void
    {
        $user = $this->userWithRole(RoleMatrix::SALES);
        $user->assignRole(RoleMatrix::ACCOUNTING);

        $expected = array_unique(array_merge(
            RoleMatrix::all()[RoleMatrix::SALES],
            RoleMatrix::all()[RoleMatrix::ACCOUNTING],
        ));

        $this->assertEqualsCanonicalizing($expected, EffectivePermissions::for($user->fresh()));
    }

    public function test_a_permission_taken_from_a_role_leaves_the_list(): void
    {
        $admin = $this->userWithRole(RoleMatrix::ADMINISTRATION);

        Role::findByName(RoleMatrix::ADMINISTRATION, 'web')->revokePermissionTo(Permission::COSTS_VIEW);

        $list = EffectivePermissions::for($admin->fresh());

        $this->assertNotContains(Permission::COSTS_VIEW, $list);
        $this->assertContains(Permission::ITEMS_MANAGE, $list);
    }

    public function test_the_list_holds_text_only_and_each_permission_once(): void
    {
        $list = EffectivePermissions::for($this->userWithRole(RoleMatrix::ADMINISTRATION));

        $this->assertSame($list, array_values(array_unique($list)));

        foreach ($list as $permission) {
            $this->assertIsString($permission);
        }
    }
}
