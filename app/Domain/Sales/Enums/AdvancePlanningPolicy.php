<?php

declare(strict_types=1);

namespace App\Domain\Sales\Enums;

use App\Domain\Shared\Exceptions\InvalidSettingValue;

/** Values of the setting advance_required_for_planning. The default (Warn) lives in the settings seed. */
enum AdvancePlanningPolicy: string
{
    case Off = 'off';
    case Warn = 'warn';
    case Block = 'block';

    public static function fromSetting(string $value): self
    {
        return self::tryFrom(strtolower(trim($value)))
            ?? throw InvalidSettingValue::for('advance_required_for_planning', $value);
    }
}
