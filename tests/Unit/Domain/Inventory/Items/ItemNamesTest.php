<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory\Items;

use App\Domain\Inventory\Exceptions\InvalidItem;
use App\Domain\Inventory\Items\ItemNames;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class ItemNamesTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_it_keeps_the_names_that_are_given_in_a_fixed_order(): void
    {
        $names = new ItemNames(['en' => 'Velvet', 'ar' => 'مخمل', 'fr' => 'Velours']);

        $this->assertSame(['ar' => 'مخمل', 'fr' => 'Velours', 'en' => 'Velvet'], $names->names);
    }

    public function test_it_trims_and_drops_empty_names(): void
    {
        $names = new ItemNames(['ar' => '   ', 'fr' => '  Velours  ', 'en' => null]);

        $this->assertSame(['fr' => 'Velours'], $names->names);
    }

    public function test_it_ignores_languages_it_does_not_know(): void
    {
        $names = new ItemNames(['fr' => 'Velours', 'de' => 'Samt']);

        $this->assertSame(['fr' => 'Velours'], $names->names);
    }

    public function test_one_name_is_enough_but_none_is_not(): void
    {
        $this->assertSame(['en' => 'Velvet'], (new ItemNames(['en' => 'Velvet']))->names);

        foreach ([[], ['fr' => ''], ['ar' => ' ', 'fr' => null], ['de' => 'Samt']] as $none) {
            $this->assertDomainError(InvalidItem::CODE, fn () => new ItemNames($none));
        }
    }

    public function test_a_name_cannot_be_longer_than_150_characters(): void
    {
        $this->assertSame(150, mb_strlen((new ItemNames(['fr' => str_repeat('é', 150)]))->names['fr']));

        $this->assertDomainError(InvalidItem::CODE, fn () => new ItemNames(['fr' => str_repeat('é', 151)]));
    }

    public function test_it_shows_the_name_in_the_asked_language(): void
    {
        $names = new ItemNames(['ar' => 'مخمل', 'fr' => 'Velours', 'en' => 'Velvet']);

        $this->assertSame('مخمل', $names->forLocale('ar'));
        $this->assertSame('Velours', $names->forLocale('fr'));
        $this->assertSame('Velvet', $names->forLocale('en'));
    }

    public function test_it_falls_back_to_french_then_arabic_then_english(): void
    {
        $this->assertSame('Velours', (new ItemNames(['fr' => 'Velours', 'en' => 'Velvet']))->forLocale('ar'));
        $this->assertSame('مخمل', (new ItemNames(['ar' => 'مخمل', 'en' => 'Velvet']))->forLocale('fr'));
        $this->assertSame('Velvet', (new ItemNames(['en' => 'Velvet']))->forLocale('ar'));
        $this->assertSame('Velours', (new ItemNames(['fr' => 'Velours']))->forLocale('de'));
    }
}
