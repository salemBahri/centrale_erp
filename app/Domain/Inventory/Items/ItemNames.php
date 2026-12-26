<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Items;

use App\Domain\Inventory\Exceptions\InvalidItem;

/**
 * The name of an item in Arabic, French and English. One language is enough;
 * the others are shown from the first one available.
 */
final readonly class ItemNames
{
    public const LOCALES = ['ar', 'fr', 'en'];
    public const MAX_LENGTH = 150;

    /** @var array<string, string> only the languages that have a name, in ar, fr, en order */
    public array $names;

    /** @param array<string, ?string> $names */
    public function __construct(array $names)
    {
        $clean = [];

        foreach (self::LOCALES as $locale) {
            $value = trim((string) ($names[$locale] ?? ''));

            if ($value === '') {
                continue;
            }

            if (mb_strlen($value) > self::MAX_LENGTH) {
                throw InvalidItem::nameTooLong($locale);
            }

            $clean[$locale] = $value;
        }

        if ($clean === []) {
            throw InvalidItem::noName();
        }

        $this->names = $clean;
    }

    public function forLocale(string $locale): string
    {
        foreach ([$locale, 'fr', 'ar', 'en'] as $candidate) {
            if (isset($this->names[$candidate])) {
                return $this->names[$candidate];
            }
        }

        return reset($this->names);
    }
}
