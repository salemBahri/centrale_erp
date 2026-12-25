<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Enums\OverconsumptionPolicy;
use App\Domain\Shared\Exceptions\InvalidSettingValue;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\Ports\SettingsReader;
use App\Domain\Shared\SettingKey;

/**
 * The threshold and the policy always come from settings. There is no
 * default in this class: the 10 % default lives in the settings seed.
 */
final readonly class OverconsumptionConfig
{
    private function __construct(
        public string $percent,
        public OverconsumptionPolicy $policy,
    ) {}

    public static function of(string $percent, OverconsumptionPolicy $policy): self
    {
        $percent = trim($percent);

        if (preg_match('/^\d+(\.\d+)?$/', $percent) !== 1) {
            throw InvalidSettingValue::for(SettingKey::OVERCONSUMPTION_PERCENT, $percent);
        }

        return new self($percent, $policy);
    }

    public static function fromSettings(SettingsReader $settings): self
    {
        $percent = $settings->getString(SettingKey::OVERCONSUMPTION_PERCENT)
            ?? throw SettingMissing::for(SettingKey::OVERCONSUMPTION_PERCENT);
        $policy = $settings->getString(SettingKey::OVERCONSUMPTION_POLICY)
            ?? throw SettingMissing::for(SettingKey::OVERCONSUMPTION_POLICY);

        return self::of($percent, OverconsumptionPolicy::fromSetting($policy));
    }
}
