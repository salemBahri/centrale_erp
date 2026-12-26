<?php

namespace Tests\Feature\Access;

use App\Domain\Shared\Permission;
use App\Models\User;
use App\Support\Access\EffectivePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class EffectivePermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
    }

    public function test_nobody_signed_in_holds_nothing(): void
    {
        $this->assertSame([], EffectivePermissions::for(null));
    }

    public function test_an_ordinary_user_may_only_look_at_items_units_and_warehouses(): void
    {
        $this->assertEqualsCanonicalizing(
            [Permission::ITEMS_VIEW, Permission::UNITS_VIEW, Permission::WAREHOUSES_VIEW],
            EffectivePermissions::for(User::factory()->create()),
        );
    }

    public function test_the_administrator_holds_every_permission_that_has_a_gate(): void
    {
        $admin = User::factory()->create(['email' => 'admin@rabt.test']);

        $this->assertEqualsCanonicalizing([
            Permission::SETTINGS_MANAGE,
            Permission::ITEMS_VIEW,
            Permission::ITEMS_MANAGE,
            Permission::WAREHOUSES_MANAGE,
            Permission::CUSTOMERS_MANAGE,
            Permission::SUPPLIERS_MANAGE,
            Permission::COSTS_VIEW,
            Permission::UNITS_VIEW,
            Permission::UNITS_MANAGE,
            Permission::WAREHOUSES_VIEW,
            Permission::CUSTOMERS_VIEW,
            Permission::SUPPLIERS_VIEW,
        ], EffectivePermissions::for($admin));
    }

    public function test_it_follows_the_gates(): void
    {
        $admin = User::factory()->create(['email' => 'admin@rabt.test']);

        Gate::define(Permission::COSTS_VIEW, fn () => false);

        $this->assertNotContains(Permission::COSTS_VIEW, EffectivePermissions::for($admin));
        $this->assertContains(Permission::ITEMS_MANAGE, EffectivePermissions::for($admin));
    }

    public function test_the_list_holds_text_only_and_each_permission_once(): void
    {
        $list = EffectivePermissions::for(User::factory()->create(['email' => 'admin@rabt.test']));

        $this->assertSame($list, array_values(array_unique($list)));

        foreach ($list as $permission) {
            $this->assertIsString($permission);
        }
    }
}
