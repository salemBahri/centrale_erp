<?php

namespace Tests\Feature\Settings;

use App\Domain\Inventory\Enums\OverconsumptionPolicy;
use App\Domain\Inventory\Rules\OverconsumptionConfig;
use App\Domain\Sales\Enums\AdvancePlanningPolicy;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\Ports\SettingsReader;
use App\Domain\Shared\SettingKey;
use App\Models\Setting;
use App\Support\Settings\DatabaseSettings;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_is_a_settings_reader_for_the_domain(): void
    {
        $this->assertInstanceOf(SettingsReader::class, new DatabaseSettings());
    }

    public function test_it_reads_stored_values_and_returns_null_for_unknown_keys(): void
    {
        $this->seed(SettingsSeeder::class);
        $reader = new DatabaseSettings();

        $this->assertSame('10', $reader->getString('overconsumption_percent'));
        $this->assertNull($reader->getString('nope'));
    }

    public function test_the_seeded_values_feed_the_domain_rules(): void
    {
        $this->seed(SettingsSeeder::class);
        $reader = new DatabaseSettings();

        $config = OverconsumptionConfig::fromSettings($reader);

        $this->assertSame('10', $config->percent);
        $this->assertSame(OverconsumptionPolicy::OverrideWithPermission, $config->policy);
        $this->assertSame(AdvancePlanningPolicy::Warn, AdvancePlanningPolicy::fromSetting($reader->getString(SettingKey::ADVANCE_REQUIRED_FOR_PLANNING)));
    }

    public function test_the_domain_refuses_to_guess_when_nothing_is_seeded(): void
    {
        $this->expectException(SettingMissing::class);

        OverconsumptionConfig::fromSettings(new DatabaseSettings());
    }

    public function test_values_are_cached_until_the_cache_is_cleared(): void
    {
        $this->seed(SettingsSeeder::class);
        $reader = new DatabaseSettings();

        $this->assertSame('10', $reader->getString('overconsumption_percent'));

        Setting::where('key', 'overconsumption_percent')->update(['value' => '20']);
        $this->assertSame('10', $reader->getString('overconsumption_percent'));

        $reader->forget();
        $this->assertSame('20', $reader->getString('overconsumption_percent'));
    }
}
