<?php

namespace Tests\Feature\Core;

use App\Domain\Inventory\Exceptions\InvalidItem;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Exceptions\UnknownUnit;
use App\Domain\Shared\Quantity\Unit;
use App\Support\Http\DomainErrorMessage;
use Tests\TestCase;

class DomainErrorMessageTest extends TestCase
{
    public function test_a_rule_is_explained_by_its_code_and_reason(): void
    {
        app()->setLocale('en');
        $this->assertSame('Enter a name in at least one language.', DomainErrorMessage::for(InvalidItem::noName()));

        app()->setLocale('fr');
        $this->assertSame('Saisissez un nom dans au moins une langue.', DomainErrorMessage::for(InvalidItem::noName()));

        app()->setLocale('ar');
        $this->assertSame('أدخل اسماً بلغة واحدة على الأقل.', DomainErrorMessage::for(InvalidItem::noName()));
    }

    public function test_the_details_of_the_refusal_fill_the_message(): void
    {
        app()->setLocale('en');
        $this->assertSame('The unit kg is no longer in use.', DomainErrorMessage::for(InvalidItem::unitInactive('kg')));

        app()->setLocale('fr');
        $this->assertSame("L'unité kg n'est plus utilisée.", DomainErrorMessage::for(InvalidItem::unitInactive('kg')));

        app()->setLocale('ar');
        $this->assertStringContainsString('kg', DomainErrorMessage::for(InvalidItem::unitInactive('kg')));
    }

    public function test_a_code_without_reasons_has_one_message(): void
    {
        app()->setLocale('en');

        $this->assertSame('The unit roll does not exist.', DomainErrorMessage::for(UnknownUnit::forUnit(new Unit('roll'))));
    }

    public function test_a_rule_that_has_no_translation_yet_shows_its_own_message(): void
    {
        app()->setLocale('fr');

        // A rule nobody has translated: made here so the test never depends on which rules get translated later.
        $exception = new class('UNTRANSLATED_RULE_FOR_TESTS', 'The rule says this in its own words.', ['reason' => 'whatever']) extends DomainRuleException {
        };

        $this->assertSame('The rule says this in its own words.', DomainErrorMessage::for($exception));
    }
}
