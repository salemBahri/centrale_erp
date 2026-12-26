<?php

namespace Tests\Feature\Settings;

use App\Domain\Settings\SettingCatalog;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_three_settings_with_their_defaults(): void
    {
        $this->seed(SettingsSeeder::class);

        $this->assertSame(count(SettingCatalog::all()), Setting::count());

        $percent = Setting::where('key', 'overconsumption_percent')->sole();
        $this->assertSame('10', $percent->value);
        $this->assertSame('10', $percent->default_value);
        $this->assertSame('decimal', $percent->type);
        $this->assertSame('production', $percent->group);

        $advance = Setting::where('key', 'advance_required_for_planning')->sole();
        $this->assertSame('warn', $advance->value);
        $this->assertSame(['off', 'warn', 'block'], $advance->options);

        $policy = Setting::where('key', 'overconsumption_policy')->sole();
        $this->assertSame('override_with_permission', $policy->value);
        $this->assertSame(['block', 'override_with_permission', 'warn'], $policy->options);
    }

    public function test_running_it_twice_does_not_duplicate(): void
    {
        $this->seed(SettingsSeeder::class);
        $this->seed(SettingsSeeder::class);

        $this->assertSame(count(SettingCatalog::all()), Setting::count());
    }

    public function test_it_never_overwrites_a_value_an_administrator_changed(): void
    {
        $this->seed(SettingsSeeder::class);
        Setting::where('key', 'overconsumption_percent')->update(['value' => '15']);

        $this->seed(SettingsSeeder::class);

        $this->assertSame('15', Setting::where('key', 'overconsumption_percent')->value('value'));
    }

    public function test_it_refreshes_the_metadata(): void
    {
        $this->seed(SettingsSeeder::class);
        Setting::where('key', 'advance_required_for_planning')->update(['default_value' => 'stale', 'options' => json_encode(['x'])]);

        $this->seed(SettingsSeeder::class);

        $advance = Setting::where('key', 'advance_required_for_planning')->sole();
        $this->assertSame('warn', $advance->default_value);
        $this->assertSame(['off', 'warn', 'block'], $advance->options);
    }

    public function test_the_database_seeder_creates_the_administrator_and_the_settings(): void
    {
        config(['rabt.admin' => ['name' => 'Chef', 'email' => 'admin@rabt.test', 'password' => 'a-long-passphrase-123']]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@rabt.test')->count());
        $this->assertSame(count(SettingCatalog::all()), Setting::count());
    }
}
