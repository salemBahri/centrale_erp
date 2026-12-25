<?php

namespace Tests\Feature\Settings;

use App\Actions\Settings\ChangeSetting;
use App\Domain\Inventory\Enums\OverconsumptionPolicy;
use App\Domain\Inventory\Rules\OverconsumptionConfig;
use App\Domain\Settings\Exceptions\UnknownSetting;
use App\Domain\Shared\Exceptions\InvalidSettingValue;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\Settings\DatabaseSettings;
use Database\Seeders\SettingsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChangeSettingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->seed(SettingsSeeder::class);
    }

    private function change(User $actor, string $key, string $value, ?string $reason = null): Setting
    {
        return app(ChangeSetting::class)->handle($actor, $key, $value, $reason);
    }

    public function test_the_administrator_changes_a_setting_and_the_history_records_it(): void
    {
        $setting = $this->change($this->admin, 'overconsumption_percent', '15', '  seasonal waste ');

        $this->assertSame('15', $setting->fresh()->value);

        $log = AuditLog::where('event', 'setting.changed')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame($setting->getMorphClass(), $log->auditable_type);
        $this->assertSame($setting->id, $log->auditable_id);
        $this->assertSame(['value' => '10'], $log->old_values);
        $this->assertSame(['value' => '15'], $log->new_values);
        $this->assertSame('seasonal waste', $log->reason);
    }

    public function test_the_reason_is_optional_for_settings(): void
    {
        $this->change($this->admin, 'advance_required_for_planning', 'block');

        $this->assertNull(AuditLog::where('event', 'setting.changed')->sole()->reason);
    }

    public function test_anyone_else_is_refused_and_nothing_changes(): void
    {
        $other = User::factory()->create();

        try {
            $this->change($other, 'overconsumption_percent', '99');
            $this->fail('Expected a refusal.');
        } catch (AuthorizationException) {
            $this->assertSame('10', Setting::where('key', 'overconsumption_percent')->value('value'));
            $this->assertSame(0, AuditLog::where('event', 'setting.changed')->count());
        }
    }

    public function test_an_invalid_value_is_refused_and_nothing_changes(): void
    {
        foreach ([['overconsumption_percent', '-3'], ['overconsumption_percent', 'abc'], ['overconsumption_policy', 'maybe'], ['advance_required_for_planning', '']] as [$key, $value]) {
            try {
                $this->change($this->admin, $key, $value);
                $this->fail("Expected '{$value}' to be refused for {$key}.");
            } catch (InvalidSettingValue) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame('10', Setting::where('key', 'overconsumption_percent')->value('value'));
        $this->assertSame(0, AuditLog::where('event', 'setting.changed')->count());
    }

    public function test_an_unknown_key_is_refused(): void
    {
        $this->expectException(UnknownSetting::class);

        $this->change($this->admin, 'not_a_setting', '1');
    }

    public function test_a_known_setting_that_was_never_seeded_is_reported(): void
    {
        Setting::where('key', 'overconsumption_percent')->delete();

        $this->expectException(SettingMissing::class);

        $this->change($this->admin, 'overconsumption_percent', '12');
    }

    public function test_setting_the_same_value_changes_nothing(): void
    {
        $this->change($this->admin, 'overconsumption_percent', '10');
        $this->change($this->admin, 'advance_required_for_planning', 'WARN');

        $this->assertSame(0, AuditLog::where('event', 'setting.changed')->count());
    }

    public function test_the_value_is_stored_in_its_normal_form(): void
    {
        $this->change($this->admin, 'overconsumption_policy', ' BLOCK ');

        $this->assertSame('block', Setting::where('key', 'overconsumption_policy')->value('value'));
    }

    public function test_the_domain_sees_the_new_value_immediately(): void
    {
        $reader = app(DatabaseSettings::class);
        $this->assertSame('10', OverconsumptionConfig::fromSettings($reader)->percent);

        $this->change($this->admin, 'overconsumption_percent', '25.5');
        $this->change($this->admin, 'overconsumption_policy', 'block');

        $config = OverconsumptionConfig::fromSettings($reader);
        $this->assertSame('25.5', $config->percent);
        $this->assertSame(OverconsumptionPolicy::Block, $config->policy);
    }

    public function test_every_change_keeps_its_own_history_entry(): void
    {
        $this->change($this->admin, 'overconsumption_percent', '12');
        $this->change($this->admin, 'overconsumption_percent', '14');

        $logs = AuditLog::where('event', 'setting.changed')->orderBy('id')->get();

        $this->assertCount(2, $logs);
        $this->assertSame(['value' => '10'], $logs[0]->old_values);
        $this->assertSame(['value' => '12'], $logs[1]->old_values);
        $this->assertSame(['value' => '14'], $logs[1]->new_values);
    }
}
