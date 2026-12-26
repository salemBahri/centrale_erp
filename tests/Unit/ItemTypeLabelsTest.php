<?php

namespace Tests\Unit;

use App\Domain\Inventory\Items\ItemType;
use PHPUnit\Framework\TestCase;

/** The interface names each item type in resources/js/lib/items.js; it must follow the domain. */
final class ItemTypeLabelsTest extends TestCase
{
    /** @return array<string, string> type => English label */
    private function labels(): array
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/resources/js/lib/items.js');

        $this->assertSame(1, preg_match('/typeLabels\s*=\s*\{(.*?)\}/s', $source, $block));
        preg_match_all("/^\\s*([a-z_]+):\\s*'([^']+)'/m", $block[1], $pairs, PREG_SET_ORDER);

        $labels = [];
        foreach ($pairs as [, $type, $label]) {
            $labels[$type] = $label;
        }

        return $labels;
    }

    public function test_every_item_type_has_a_label_and_nothing_else_does(): void
    {
        $this->assertSame(
            array_map(fn (ItemType $t) => $t->value, ItemType::cases()),
            array_keys($this->labels()),
        );
    }

    public function test_every_label_is_translated(): void
    {
        foreach (['fr', 'ar'] as $locale) {
            $dictionary = json_decode(file_get_contents(dirname(__DIR__, 2) . "/lang/{$locale}.json"), true, 512, JSON_THROW_ON_ERROR);

            foreach ($this->labels() as $type => $label) {
                $this->assertArrayHasKey($label, $dictionary, "{$locale}: {$type}");
            }
        }
    }
}
