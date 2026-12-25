<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

use App\Domain\Shared\Exceptions\InvalidSettingValue;
use App\Domain\Shared\SettingKey;

enum OverconsumptionPolicy: string
{
    case Block = 'block';
    case OverrideWithPermission = 'override_with_permission';
    case Warn = 'warn';

    public static function fromSetting(string $value): self
    {
        return self::tryFrom(strtolower(trim($value)))
            ?? throw InvalidSettingValue::for(SettingKey::OVERCONSUMPTION_POLICY, $value);
    }
}
