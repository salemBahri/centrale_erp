<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Items;

use App\Domain\Inventory\Exceptions\InvalidItem;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\Ports\SettingsReader;
use App\Domain\Shared\SettingKey;

/**
 * How item codes look: PREFIX-00001. The prefix of each type and the number
 * of digits come from the settings. The sequence is counted per prefix, so
 * two types that share a prefix can never produce the same code.
 */
final readonly class ItemCodeFormat
{
    public const PREFIX_PATTERN = '/^[A-Z0-9]{1,6}$/';
    public const MIN_WIDTH = 3;
    public const MAX_WIDTH = 8;

    public function __construct(
        public string $prefix,
        public int $width,
    ) {
        if (preg_match(self::PREFIX_PATTERN, $prefix) !== 1) {
            throw InvalidItem::badPrefix($prefix);
        }

        if ($width < self::MIN_WIDTH || $width > self::MAX_WIDTH) {
            throw InvalidItem::badCodeWidth($width);
        }
    }

    public static function prefixSettingKey(ItemType $type): string
    {
        return 'item_code_prefix_' . $type->value;
    }

    public static function forType(ItemType $type, SettingsReader $settings): self
    {
        $prefixKey = self::prefixSettingKey($type);

        return new self(
            $settings->getString($prefixKey) ?? throw SettingMissing::for($prefixKey),
            (int) ($settings->getString(SettingKey::ITEM_CODE_WIDTH) ?? throw SettingMissing::for(SettingKey::ITEM_CODE_WIDTH)),
        );
    }

    /** The counter this prefix draws its numbers from. */
    public function sequenceKey(): string
    {
        return 'item:' . $this->prefix;
    }

    public function code(int $sequence): string
    {
        if ($sequence < 1) {
            throw InvalidItem::badSequence($sequence);
        }

        return $this->prefix . '-' . str_pad((string) $sequence, $this->width, '0', STR_PAD_LEFT);
    }
}
