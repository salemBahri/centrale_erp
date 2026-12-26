<?php

namespace App\Support;

/** Cleans the names a person typed: only ar, fr and en are kept, trimmed, and empty ones are dropped. */
final class TranslatedNames
{
    private function __construct() {}

    /**
     * @param array<string, mixed> $names
     * @return array<string, string>
     */
    public static function clean(array $names): array
    {
        $clean = [];

        foreach (['ar', 'fr', 'en'] as $locale) {
            $name = $names[$locale] ?? null;

            if (is_string($name) && trim($name) !== '') {
                $clean[$locale] = trim($name);
            }
        }

        return $clean;
    }

    /** Same names, whatever the order the database keeps its JSON keys in. */
    public static function same(array $a, array $b): bool
    {
        ksort($a);
        ksort($b);

        return $a === $b;
    }
}
