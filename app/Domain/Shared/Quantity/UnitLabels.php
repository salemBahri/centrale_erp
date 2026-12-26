<?php

declare(strict_types=1);

namespace App\Domain\Shared\Quantity;

use App\Domain\Shared\Exceptions\InvalidUnitDefinition;

/**
 * What people read for a unit: its name in Arabic, French and English (one is
 * enough) and its symbol (m, m², kg).
 */
final readonly class UnitLabels
{
    public const LOCALES = ['ar', 'fr', 'en'];
    public const MAX_NAME = 100;
    public const MAX_SYMBOL = 16;

    /** @var array<string, string> only the languages that have a name, in ar, fr, en order */
    public array $names;

    public string $symbol;

    /** @param array<string, ?string> $names */
    private function __construct(array $names, string $symbol)
    {
        $this->names = $names;
        $this->symbol = $symbol;
    }

    /** @param array<string, ?string> $names */
    public static function of(string $code, array $names, string $symbol): self
    {
        $clean = [];

        foreach (self::LOCALES as $locale) {
            $value = trim((string) ($names[$locale] ?? ''));

            if ($value === '') {
                continue;
            }

            if (mb_strlen($value) > self::MAX_NAME) {
                throw InvalidUnitDefinition::nameTooLong($code);
            }

            $clean[$locale] = $value;
        }

        if ($clean === []) {
            throw InvalidUnitDefinition::noName($code);
        }

        $symbol = trim($symbol);

        if ($symbol === '' || mb_strlen($symbol) > self::MAX_SYMBOL || preg_match('/^\S+$/u', $symbol) !== 1) {
            throw InvalidUnitDefinition::badSymbol($code);
        }

        return new self($clean, $symbol);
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
