<?php

namespace Tests\Unit;

use App\Domain\Core\Parties\PartyKind;
use PHPUnit\Framework\TestCase;

/** The interface texts of customers and suppliers in resources/js/lib/partners.js must follow the domain and be translated. */
final class PartnerLabelsTest extends TestCase
{
    private function source(): string
    {
        return file_get_contents(dirname(__DIR__, 2) . '/resources/js/lib/partners.js');
    }

    /** @return list<string> every English text of a block */
    private function texts(string $block): array
    {
        $this->assertSame(1, preg_match('/' . $block . '\s*=\s*\{(.*?)\n\};/s', $this->source(), $found), $block);
        preg_match_all("/:\\s*'((?:[^'\\\\]|\\\\.)*)'/", $found[1], $matches);

        return array_map('stripcslashes', $matches[1]);
    }

    public function test_every_party_kind_has_a_label_and_nothing_else_does(): void
    {
        $this->assertSame(1, preg_match('/kindLabels\s*=\s*\{(.*?)\n\};/s', $this->source(), $block));
        preg_match_all("/^\\s*([a-z_]+):/m", $block[1], $keys);

        $this->assertSame(array_map(fn (PartyKind $k) => $k->value, PartyKind::cases()), $keys[1]);
    }

    public function test_every_text_is_translated_into_french_and_arabic(): void
    {
        foreach (['fr', 'ar'] as $locale) {
            $dictionary = json_decode(file_get_contents(dirname(__DIR__, 2) . "/lang/{$locale}.json"), true, 512, JSON_THROW_ON_ERROR);

            foreach (['partyTexts', 'kindLabels'] as $block) {
                $texts = $this->texts($block);
                $this->assertNotEmpty($texts, $block);

                foreach ($texts as $text) {
                    $this->assertArrayHasKey($text, $dictionary, "{$locale}: {$text}");
                }
            }
        }
    }

    public function test_both_lists_have_the_same_texts(): void
    {
        $this->assertSame(1, preg_match('/partyTexts\s*=\s*\{(.*?)\n\};/s', $this->source(), $block));

        preg_match_all("/^\\s{8}([a-zA-Z]+):/m", $block[1], $keys);
        $keys = $keys[1];
        $half = intdiv(count($keys), 2);

        $this->assertSame(12, count($keys));
        $this->assertSame(array_slice($keys, 0, $half), array_slice($keys, $half));
    }
}
