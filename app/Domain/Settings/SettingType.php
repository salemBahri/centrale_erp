<?php

declare(strict_types=1);

namespace App\Domain\Settings;

enum SettingType: string
{
    case Text = 'text';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case Choice = 'choice';
}
