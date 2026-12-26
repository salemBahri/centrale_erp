<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Seeders are idempotent: running this
     * twice never duplicates anything. No demo or test accounts are created.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            AdminUserSeeder::class,
            SettingsSeeder::class,
            UnitsSeeder::class,
            WarehousesSeeder::class,
            DepartmentsSeeder::class,
        ]);
    }
}
