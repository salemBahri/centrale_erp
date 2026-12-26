<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Every phrase the interface passes to t('...') must exist in both
 * lang/fr.json and lang/ar.json, so no screen ships half translated.
 */
final class JsTranslationKeysTest extends TestCase
{
    /** @return array<string, string> */
    private function load(string $locale): array
    {
        return json_decode(file_get_contents(dirname(__DIR__, 2) . "/lang/{$locale}.json"), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return array<string, list<string>> key => files that use it */
    private function usedKeys(): array
    {
        $root = dirname(__DIR__, 2) . '/resources/js';
        $used = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            $path = str_replace('\\', '/', $file->getPathname());

            if (!preg_match('/\.jsx?$/', $path) || str_contains($path, '/resources/js/tests/')) {
                continue;
            }

            preg_match_all("/\\bt\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($path), $matches);

            foreach ($matches[1] as $key) {
                $used[stripcslashes($key)][] = substr($path, strlen($root) + 1);
            }
        }

        return $used;
    }

    public function test_the_scan_finds_the_phrases_of_the_interface(): void
    {
        $used = $this->usedKeys();

        $this->assertArrayHasKey('Dashboard', $used);
        $this->assertArrayHasKey('Add item', $used);
        $this->assertGreaterThan(40, count($used));
    }

    public function test_every_phrase_is_translated_into_french_and_arabic(): void
    {
        $fr = $this->load('fr');
        $ar = $this->load('ar');

        foreach ($this->usedKeys() as $key => $files) {
            $this->assertArrayHasKey($key, $fr, "Missing in fr.json: '{$key}' (" . implode(', ', array_unique($files)) . ')');
            $this->assertArrayHasKey($key, $ar, "Missing in ar.json: '{$key}' (" . implode(', ', array_unique($files)) . ')');
        }
    }
}
