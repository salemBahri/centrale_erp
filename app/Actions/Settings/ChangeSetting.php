<?php

namespace App\Actions\Settings;

use App\Actions\Core\RecordAuditEntry;
use App\Domain\Core\Audit\AuditEvent;
use App\Domain\Settings\Exceptions\UnknownSetting;
use App\Domain\Settings\SettingCatalog;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\Permission;
use App\Models\Setting;
use App\Models\User;
use App\Support\Settings\DatabaseSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * The only way to change a setting. Needs settings.manage (otherwise a 403),
 * validates the value against the catalog, and writes the old and new value
 * to the audit trail. Setting the value it already has changes nothing.
 */
final class ChangeSetting
{
    public function __construct(
        private readonly RecordAuditEntry $audit,
        private readonly DatabaseSettings $settings,
    ) {}

    public function handle(User $actor, string $key, string $value, ?string $reason = null): Setting
    {
        Gate::forUser($actor)->authorize(Permission::SETTINGS_MANAGE);

        $definition = SettingCatalog::find($key) ?? throw UnknownSetting::forKey($key);
        $normalized = $definition->normalize($value);

        $setting = DB::transaction(function () use ($actor, $key, $normalized, $reason): Setting {
            $setting = Setting::query()->where('key', $key)->lockForUpdate()->first()
                ?? throw SettingMissing::for($key);

            $old = $setting->value;

            if ($old === $normalized) {
                return $setting;
            }

            $setting->value = $normalized;
            $setting->save();

            $this->audit->handle(
                AuditEvent::SETTING_CHANGED,
                $setting,
                ['value' => $old],
                ['value' => $normalized],
                $reason,
                $actor->id,
            );

            return $setting;
        });

        $this->settings->forget();

        return $setting;
    }
}
