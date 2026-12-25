<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    private function configure(array $override = []): void
    {
        config(['rabt.admin' => array_merge([
            'name' => 'Chef Admin',
            'email' => 'admin@rabt.test',
            'password' => 'a-long-passphrase-123',
        ], $override)]);
    }

    public function test_it_creates_the_first_administrator_with_a_hashed_password(): void
    {
        $this->configure();

        $this->seed(AdminUserSeeder::class);

        $user = User::where('email', 'admin@rabt.test')->firstOrFail();

        $this->assertSame('Chef Admin', $user->name);
        $this->assertNotSame('a-long-passphrase-123', $user->password);
        $this->assertTrue(Hash::check('a-long-passphrase-123', $user->password));
    }

    public function test_running_it_twice_keeps_one_account_and_its_password(): void
    {
        $this->configure();
        $this->seed(AdminUserSeeder::class);

        $this->configure(['password' => 'another-long-passphrase-9']);
        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('a-long-passphrase-123', User::first()->password));
    }

    public function test_it_refuses_to_run_without_credentials(): void
    {
        $this->configure(['email' => null]);

        $this->expectException(RuntimeException::class);

        $this->seed(AdminUserSeeder::class);
    }

    public function test_it_refuses_a_short_password(): void
    {
        $this->configure(['password' => 'short']);

        $this->expectException(RuntimeException::class);

        $this->seed(AdminUserSeeder::class);
    }

    public function test_the_administrator_can_log_in(): void
    {
        $this->configure();
        $this->seed(AdminUserSeeder::class);

        $this->post('/login', ['email' => 'admin@rabt.test', 'password' => 'a-long-passphrase-123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }
}