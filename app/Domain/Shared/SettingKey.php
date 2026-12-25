<?php

declare(strict_types=1);

namespace App\Domain\Shared;

final class SettingKey
{
    public const OVERCONSUMPTION_PERCENT = 'overconsumption_percent';
    public const OVERCONSUMPTION_POLICY = 'overconsumption_policy';
    public const ADVANCE_REQUIRED_FOR_PLANNING = 'advance_required_for_planning';

    private function __construct() {}
}
