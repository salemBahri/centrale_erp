<?php

namespace App\Support\Settings;

use App\Domain\Shared\Ports\SettingsReader;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/** Reads settings for the domain rules; values are cached until a setting changes. */
final class DatabaseSettings implements SettingsReader
{
    private const CACHE_KEY = 'rabt.settings';

    public function getString(string $key): ?string
    {
        return $this->all()[$key] ?? null;
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, ?string> */
    private function all(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            static fn (): array => Setting::query()->pluck('value', 'key')->all(),
        );
    }
}
