<?php

namespace Database\Seeders;

use App\Domain\Settings\SettingCatalog;
use App\Models\Setting;
use App\Support\Settings\DatabaseSettings;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Creates the settings of the catalog with their default value. Running
     * it again refreshes the metadata (type, options, default) but never
     * overwrites a value that an administrator has changed.
     */
    public function run(): void
    {
        foreach (SettingCatalog::all() as $definition) {
            $setting = Setting::firstOrNew(['key' => $definition->key]);

            $setting->fill([
                'group' => $definition->group,
                'type' => $definition->type->value,
                'default_value' => $definition->default,
                'options' => $definition->options === [] ? null : $definition->options,
            ]);

            if (!$setting->exists) {
                $setting->value = $definition->default;
            }

            $setting->save();
        }

        app(DatabaseSettings::class)->forget();
    }
}
