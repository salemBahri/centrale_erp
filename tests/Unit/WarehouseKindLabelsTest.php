<?php

namespace Tests\Unit;

use App\Domain\Inventory\Warehouses\WarehouseKind;
use PHPUnit\Framework\TestCase;

/** The interface names and explains each warehouse kind in resources/js/lib/warehouses.js; it must follow the domain. */
final class WarehouseKindLabelsTest extends TestCase
{
    /** @return array<string, string> kind => English text */
    private function block(string $name): array
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/resources/js/lib/warehouses.js');

        $this->assertSame(1, preg_match('/' . $name . '\s*=\s*\{(.*?)\n\};/s', $source, $block), $name);
        preg_match_all("/^\\s*([a-z_]+):\\s*(?:'([^']+)'|\"([^\"]+)\")/m", $block[1], $pairs, PREG_SET_ORDER);

        $texts = [];
        foreach ($pairs as $pair) {
            $texts[$pair[1]] = ($pair[3] ?? '') !== '' ? $pair[3] : $pair[2];
        }

        return $texts;
    }

    public function test_every_kind_has_a_label_and_a_hint_and_nothing_else_does(): void
    {
        $kinds = array_map(fn (WarehouseKind $k) => $k->value, WarehouseKind::cases());

        $this->assertSame($kinds, array_keys($this->block('kindLabels')));
        $this->assertSame($kinds, array_keys($this->block('kindHints')));
    }

    public function test_every_label_and_hint_is_translated(): void
    {
        foreach (['fr', 'ar'] as $locale) {
            $dictionary = json_decode(file_get_contents(dirname(__DIR__, 2) . "/lang/{$locale}.json"), true, 512, JSON_THROW_ON_ERROR);

            foreach (['kindLabels', 'kindHints'] as $block) {
                foreach ($this->block($block) as $kind => $text) {
                    $this->assertArrayHasKey($text, $dictionary, "{$locale}: {$block}.{$kind}");
                }
            }
        }
    }
}
