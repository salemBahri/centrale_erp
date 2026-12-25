<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditableUserTest extends TestCase
{
    use RefreshDatabase;

    private function logsFor(User $user, string $event)
    {
        return AuditLog::forSubject($user)->where('event', $event)->get();
    }

    public function test_creating_a_user_is_recorded_without_the_password(): void
    {
        $user = User::factory()->create(['name' => 'Amel', 'email' => 'amel@example.com']);

        $log = $this->logsFor($user, 'created')->sole();

        $this->assertSame('Amel', $log->new_values['name']);
        $this->assertSame('amel@example.com', $log->new_values['email']);
        $this->assertSame('[hidden]', $log->new_values['password']);
        $this->assertNull($log->old_values);
        $this->assertNull($log->user_id);
        $this->assertStringNotContainsString('$2y$', json_encode($log->new_values));
    }

    public function test_updating_a_user_records_the_actor_and_only_what_changed(): void
    {
        $admin = User::factory()->create();
        $staff = User::factory()->create(['name' => 'Old Name']);
        $this->actingAs($admin);

        $staff->update(['name' => 'New Name']);

        $log = $this->logsFor($staff, 'updated')->sole();

        $this->assertSame(['name' => 'Old Name'], $log->old_values);
        $this->assertSame(['name' => 'New Name'], $log->new_values);
        $this->assertSame($admin->id, $log->user_id);
    }

    public function test_a_password_change_is_recorded_but_never_its_value(): void
    {
        $staff = User::factory()->create();

        $staff->update(['password' => 'a-brand-new-passphrase']);

        $log = $this->logsFor($staff, 'updated')->sole();

        $this->assertSame(['password' => '[hidden]'], $log->old_values);
        $this->assertSame(['password' => '[hidden]'], $log->new_values);
        $this->assertStringNotContainsString('a-brand-new-passphrase', json_encode($log->toArray()));
        $this->assertStringNotContainsString('$2y$', json_encode($log->toArray()));
    }

    public function test_a_remember_token_refresh_leaves_no_trace(): void
    {
        $staff = User::factory()->create();

        $staff->forceFill(['remember_token' => 'token-123'])->save();

        $this->assertCount(0, $this->logsFor($staff, 'updated'));
    }

    public function test_saving_without_changes_leaves_no_trace(): void
    {
        $staff = User::factory()->create();

        $staff->save();

        $this->assertCount(0, $this->logsFor($staff, 'updated'));
    }

    public function test_a_profile_update_through_the_application_is_attributed_to_the_user(): void
    {
        $user = User::factory()->create(['name' => 'Before']);

        $this->actingAs($user)->patch('/profile', ['name' => 'After', 'email' => $user->email])->assertRedirect('/profile');

        $log = $this->logsFor($user, 'updated')->sole();

        $this->assertSame($user->id, $log->user_id);
        $this->assertSame(['name' => 'Before'], $log->old_values);
        $this->assertSame(['name' => 'After'], $log->new_values);
    }
}
