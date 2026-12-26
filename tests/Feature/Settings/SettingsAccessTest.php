<?php

namespace Tests\Feature\Settings;

use App\Domain\Shared\Permission;
use App\Models\User;
use App\Support\Access\RoleMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SettingsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_seeded_administrator_may_manage_settings(): void
    {

        $admin = $this->userWithRole(RoleMatrix::ADMINISTRATION);
        $other = $this->userWithRole(RoleMatrix::WORKSHOP_SUPERVISOR);

        $this->assertTrue(Gate::forUser($admin)->allows(Permission::SETTINGS_MANAGE));
        $this->assertFalse(Gate::forUser($other)->allows(Permission::SETTINGS_MANAGE));
    }

    public function test_nobody_may_manage_settings_when_no_administrator_is_configured(): void
    {
        config(['rabt.admin.email' => null]);

        $this->assertFalse(Gate::forUser(User::factory()->create())->allows(Permission::SETTINGS_MANAGE));
    }
}
