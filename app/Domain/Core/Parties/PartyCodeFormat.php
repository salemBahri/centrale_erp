<?php

declare(strict_types=1);

namespace App\Domain\Core\Parties;

use App\Domain\Core\Exceptions\InvalidParty;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\Ports\SettingsReader;
use App\Domain\Shared\SettingKey;

/**
 * How customer and supplier codes look: CLI-00001, FOU-00001. The prefixes
 * and the number of digits come from the settings. The counter belongs to
 * the prefix, so two lists with the same prefix never produce the same code.
 */
final readonly class PartyCodeFormat
{
    public const PREFIX_PATTERN = '/^[A-Z0-9]{1,6}$/';
    public const MIN_WIDTH = 3;
    public const MAX_WIDTH = 8;

    public function __construct(
        public string $prefix,
        public int $width,
    ) {
        if (preg_match(self::PREFIX_PATTERN, $prefix) !== 1) {
            throw InvalidParty::badPrefix($prefix);
        }

        if ($width < self::MIN_WIDTH || $width > self::MAX_WIDTH) {
            throw InvalidParty::badCodeWidth($width);
        }
    }

    public static function forType(PartyType $type, SettingsReader $settings): self
    {
        $prefixKey = $type->prefixSettingKey();

        return new self(
            $settings->getString($prefixKey) ?? throw SettingMissing::for($prefixKey),
            (int) ($settings->getString(SettingKey::PARTY_CODE_WIDTH) ?? throw SettingMissing::for(SettingKey::PARTY_CODE_WIDTH)),
        );
    }

    public function sequenceKey(): string
    {
        return 'party:' . $this->prefix;
    }

    public function code(int $sequence): string
    {
        if ($sequence < 1) {
            throw InvalidParty::badSequence($sequence);
        }

        return $this->prefix . '-' . str_pad((string) $sequence, $this->width, '0', STR_PAD_LEFT);
    }
}
