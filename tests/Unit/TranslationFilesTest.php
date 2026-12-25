<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The same lang/<locale>.json files feed Laravel (__()) and React (t()).
 * They must stay valid and complete.
 */
final class TranslationFilesTest extends TestCase
{
    /** @return array<string, string> */
    private function load(string $locale): array
    {
        $path = dirname(__DIR__, 2) . "/lang/{$locale}.json";

        $this->assertFileExists($path);

        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($data);

        return $data;
    }

    public function test_every_language_file_is_valid_json(): void
    {
        foreach (['ar', 'fr', 'en'] as $locale) {
            $this->load($locale);
        }
    }

    public function test_english_is_the_source_language_and_needs_no_entries(): void
    {
        $this->assertSame([], $this->load('en'));
    }

    public function test_french_and_arabic_define_exactly_the_same_phrases(): void
    {
        $fr = array_keys($this->load('fr'));
        $ar = array_keys($this->load('ar'));
        sort($fr);
        sort($ar);

        $this->assertNotEmpty($fr);
        $this->assertSame($fr, $ar);
    }

    public function test_no_translation_is_empty(): void
    {
        foreach (['fr', 'ar'] as $locale) {
            foreach ($this->load($locale) as $key => $value) {
                $this->assertIsString($value, "{$locale}: {$key}");
                $this->assertNotSame('', trim($value), "{$locale}: {$key}");
            }
        }
    }

    public function test_placeholders_are_kept_in_every_translation(): void
    {
        foreach (['fr', 'ar'] as $locale) {
            foreach ($this->load($locale) as $key => $value) {
                preg_match_all('/:[a-z_]+/i', $key, $expected);
                foreach ($expected[0] as $placeholder) {
                    $this->assertStringContainsString($placeholder, $value, "{$locale}: {$key}");
                }
            }
        }
    }
}
