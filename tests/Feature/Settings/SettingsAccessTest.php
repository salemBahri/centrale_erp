<?php

namespace Tests\Feature\Settings;

use App\Domain\Shared\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SettingsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_seeded_administrator_may_manage_settings(): void
    {
        config(['rabt.admin.email' => 'admin@rabt.test']);

        $admin = User::factory()->create(['email' => 'Admin@Rabt.test']);
        $other = User::factory()->create();

        $this->assertTrue(Gate::forUser($admin)->allows(Permission::SETTINGS_MANAGE));
        $this->assertFalse(Gate::forUser($other)->allows(Permission::SETTINGS_MANAGE));
    }

    public function test_nobody_may_manage_settings_when_no_administrator_is_configured(): void
    {
        config(['rabt.admin.email' => null]);

        $this->assertFalse(Gate::forUser(User::factory()->create())->allows(Permission::SETTINGS_MANAGE));
    }
}
