<?php

declare(strict_types=1);

namespace App\Domain\Settings;

use App\Domain\Shared\Exceptions\InvalidSettingValue;

/**
 * What a setting is: its type, its default and what values it accepts.
 * Validation lives here so that nothing invalid can be stored.
 */
final readonly class SettingDefinition
{
    /**
     * @param list<string> $options allowed values of a Choice setting
     * @param ?string $min lowest accepted value of an Integer or Decimal setting
     */
    public function __construct(
        public string $key,
        public string $group,
        public SettingType $type,
        public string $default,
        public array $options = [],
        public ?string $min = null,
    ) {}

    /** Returns the value in the form it is stored, or throws INVALID_SETTING_VALUE. */
    public function normalize(string $raw): string
    {
        $value = trim($raw);

        $valid = match ($this->type) {
            SettingType::Text => $value !== '',
            SettingType::Integer => preg_match('/^-?\d+$/', $value) === 1,
            SettingType::Decimal => preg_match('/^-?\d+(\.\d+)?$/', $value) === 1,
            SettingType::Boolean => in_array(strtolower($value), ['1', '0', 'true', 'false'], true),
            SettingType::Choice => in_array(strtolower($value), $this->options, true),
        };

        if (!$valid) {
            throw InvalidSettingValue::for($this->key, $raw);
        }

        if ($this->type === SettingType::Boolean) {
            return in_array(strtolower($value), ['1', 'true'], true) ? '1' : '0';
        }

        if ($this->type === SettingType::Choice) {
            return strtolower($value);
        }

        $numeric = $this->type === SettingType::Integer || $this->type === SettingType::Decimal;

        if ($numeric && $this->min !== null && bccomp($value, $this->min, 10) < 0) {
            throw InvalidSettingValue::for($this->key, $raw);
        }

        return $value;
    }
}
