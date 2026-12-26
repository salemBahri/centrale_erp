<?php

namespace Tests\Unit;

use App\Domain\Shared\Quantity\UnitCategory;
use PHPUnit\Framework\TestCase;

/** The interface names each unit category in resources/js/lib/units.js; it must follow the domain. */
final class UnitCategoryLabelsTest extends TestCase
{
    /** @return array<string, string> category => English label */
    private function labels(): array
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/resources/js/lib/units.js');

        $this->assertSame(1, preg_match('/categoryLabels\s*=\s*\{(.*?)\}/s', $source, $block));
        preg_match_all("/^\\s*([a-z_]+):\\s*'([^']+)'/m", $block[1], $pairs, PREG_SET_ORDER);

        $labels = [];
        foreach ($pairs as [, $category, $label]) {
            $labels[$category] = $label;
        }

        return $labels;
    }

    public function test_every_category_has_a_label_and_nothing_else_does(): void
    {
        $this->assertSame(
            array_map(fn (UnitCategory $c) => $c->value, UnitCategory::cases()),
            array_keys($this->labels()),
        );
    }

    public function test_every_label_is_translated(): void
    {
        foreach (['fr', 'ar'] as $locale) {
            $dictionary = json_decode(file_get_contents(dirname(__DIR__, 2) . "/lang/{$locale}.json"), true, 512, JSON_THROW_ON_ERROR);

            foreach ($this->labels() as $category => $label) {
                $this->assertArrayHasKey($label, $dictionary, "{$locale}: {$category}");
            }
        }
    }
}
