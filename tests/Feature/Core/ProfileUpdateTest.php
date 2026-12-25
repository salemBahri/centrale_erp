<?php

namespace Tests\Feature\Core;

use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_the_profile_confirms_with_a_flash_message(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', ['name' => 'New Name', 'email' => $user->email])
            ->assertRedirect('/profile')
            ->assertSessionHas('success', __('Profile updated.'));
    }

    public function test_the_profile_controller_has_no_account_deletion(): void
    {
        $this->assertFalse(method_exists(ProfileController::class, 'destroy'));
    }
}
