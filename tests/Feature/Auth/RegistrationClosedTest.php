<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationClosedTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'password-123456',
            'password_confirmation' => 'password-123456',
        ];
    }

    public function test_the_registration_screen_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_nobody_can_register_by_posting_the_form(): void
    {
        $this->post('/register', $this->payload())->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'intruder@example.com']);
    }

    public function test_a_logged_in_user_cannot_register_another_account(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/register', $this->payload())
            ->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'intruder@example.com']);
    }
}