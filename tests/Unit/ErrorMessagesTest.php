<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** The texts shown when a business rule refuses something exist, with the same placeholders, in every language. */
final class ErrorMessagesTest extends TestCase
{
    /** @return array<string, string> dotted key => text */
    private function flat(string $locale): array
    {
        $messages = require dirname(__DIR__, 2) . "/lang/{$locale}/errors.php";
        $flat = [];

        $walk = function (array $node, string $prefix) use (&$walk, &$flat): void {
            foreach ($node as $key => $value) {
                is_array($value) ? $walk($value, "{$prefix}{$key}.") : $flat["{$prefix}{$key}"] = $value;
            }
        };
        $walk($messages, '');

        return $flat;
    }

    /** @return list<string> */
    private function placeholders(string $text): array
    {
        preg_match_all('/:[a-z_]+/i', $text, $found);
        sort($found[0]);

        return $found[0];
    }

    public function test_the_three_languages_define_the_same_messages(): void
    {
        $en = array_keys($this->flat('en'));
        sort($en);

        foreach (['fr', 'ar'] as $locale) {
            $keys = array_keys($this->flat($locale));
            sort($keys);

            $this->assertSame($en, $keys, $locale);
        }

        $this->assertContains('INVALID_ITEM.no_name', $en);
        $this->assertContains('UNKNOWN_UNIT', $en);
    }

    public function test_no_message_is_empty_and_placeholders_are_kept(): void
    {
        $en = $this->flat('en');

        foreach (['en', 'fr', 'ar'] as $locale) {
            foreach ($this->flat($locale) as $key => $text) {
                $this->assertIsString($text, "{$locale}.{$key}");
                $this->assertNotSame('', trim($text), "{$locale}.{$key}");
                $this->assertSame($this->placeholders($en[$key]), $this->placeholders($text), "{$locale}.{$key}");
            }
        }
    }
}
