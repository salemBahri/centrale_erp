<?php

declare(strict_types=1);

namespace App\Domain\Core\Employees;

use App\Domain\Core\Exceptions\InvalidParty;
use App\Domain\Core\Parties\PartyCodeFormat;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\Ports\SettingsReader;
use App\Domain\Shared\SettingKey;

/**
 * How employee codes look: EMP-00001. The prefix comes from the settings; the
 * number of digits is the one customers and suppliers use.
 */
final readonly class EmployeeCodeFormat
{
    public function __construct(
        public string $prefix,
        public int $width,
    ) {
        if (preg_match(PartyCodeFormat::PREFIX_PATTERN, $prefix) !== 1) {
            throw InvalidParty::badPrefix($prefix);
        }

        if ($width < PartyCodeFormat::MIN_WIDTH || $width > PartyCodeFormat::MAX_WIDTH) {
            throw InvalidParty::badCodeWidth($width);
        }
    }

    public static function fromSettings(SettingsReader $settings): self
    {
        return new self(
            $settings->getString(SettingKey::EMPLOYEE_CODE_PREFIX) ?? throw SettingMissing::for(SettingKey::EMPLOYEE_CODE_PREFIX),
            (int) ($settings->getString(SettingKey::PARTY_CODE_WIDTH) ?? throw SettingMissing::for(SettingKey::PARTY_CODE_WIDTH)),
        );
    }

    public function sequenceKey(): string
    {
        return 'employee:' . $this->prefix;
    }

    public function code(int $sequence): string
    {
        if ($sequence < 1) {
            throw InvalidParty::badSequence($sequence);
        }

        return $this->prefix . '-' . str_pad((string) $sequence, $this->width, '0', STR_PAD_LEFT);
    }
}
