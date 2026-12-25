<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    private const MIN_PASSWORD_LENGTH = 12;

    /**
     * Creates the first administrator from ADMIN_* settings. Safe to run
     * again: an existing account is left untouched, its password included.
     */
    public function run(): void
    {
        $name = config('rabt.admin.name');
        $email = config('rabt.admin.email');
        $password = config('rabt.admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env before seeding the first administrator.');
        }

        if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new RuntimeException('ADMIN_PASSWORD must be at least '.self::MIN_PASSWORD_LENGTH.' characters long.');
        }

        $user = User::firstOrNew(['email' => $email]);

        if ($user->exists) {
            return;
        }

        $user->name = filled($name) ? $name : 'Administrator';
        $user->password = Hash::make($password);
        $user->email_verified_at = now();
        $user->save();
    }
}