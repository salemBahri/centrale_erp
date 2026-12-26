<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Core\Parties;

use App\Domain\Core\Exceptions\InvalidParty;
use App\Domain\Core\Parties\PartyFields;
use PHPUnit\Framework\TestCase;

final class PartyFieldsTest extends TestCase
{
    /** @return array{0: string, 1: string} the field and the reason of the refusal */
    private function refusal(callable $call): array
    {
        try {
            $call();
        } catch (InvalidParty $e) {
            return [$e->context()['field'], $e->context()['reason']];
        }

        $this->fail('Expected a refusal.');
    }

    public function test_a_name_is_required_trimmed_and_limited(): void
    {
        $this->assertSame('Meubles Ben Ali', PartyFields::name('name', '  Meubles Ben Ali '));
        $this->assertSame(150, mb_strlen(PartyFields::name('name', str_repeat('é', 150))));
        $this->assertSame(['name', 'empty'], $this->refusal(fn () => PartyFields::name('name', '   ')));
        $this->assertSame(['name', 'empty'], $this->refusal(fn () => PartyFields::name('name', null)));
        $this->assertSame(['name', 'too_long'], $this->refusal(fn () => PartyFields::name('name', str_repeat('é', 151))));
    }

    public function test_an_optional_text_is_null_when_empty(): void
    {
        $this->assertNull(PartyFields::text('city', null, 100));
        $this->assertNull(PartyFields::text('city', '   ', 100));
        $this->assertSame('Sfax', PartyFields::text('city', ' Sfax ', 100));
        $this->assertSame(['city', 'too_long'], $this->refusal(fn () => PartyFields::text('city', str_repeat('x', 101), 100)));
    }

    public function test_a_phone_number_may_have_a_plus_digits_spaces_dots_dashes_and_brackets(): void
    {
        $this->assertSame('+216 71 123 456', PartyFields::phone('phone', ' +216 71 123 456 '));
        $this->assertSame('(021) 555-1234', PartyFields::phone('phone', '(021) 555-1234'));
        $this->assertNull(PartyFields::phone('phone', ''));

        foreach (['abc123', '12345', '++21612345', '71 123 456 x', str_repeat('1', 31)] as $bad) {
            $this->assertSame(['phone', 'bad_format'], $this->refusal(fn () => PartyFields::phone('phone', $bad)), $bad);
        }
    }

    public function test_an_email_is_checked_and_put_in_lower_case(): void
    {
        $this->assertSame('amel@example.com', PartyFields::email('email', ' Amel@Example.COM '));
        $this->assertNull(PartyFields::email('email', null));

        foreach (['not-an-email', 'a b@x.com', '@x.com', 'x@'] as $bad) {
            $this->assertSame(['email', 'bad_format'], $this->refusal(fn () => PartyFields::email('email', $bad)), $bad);
        }
    }

    public function test_a_country_is_a_two_letter_code_in_capitals(): void
    {
        $this->assertSame('TN', PartyFields::country('country', ' tn '));
        $this->assertNull(PartyFields::country('country', ''));

        foreach (['TUN', 'T', 'T1', 'تونس'] as $bad) {
            $this->assertSame(['country', 'bad_format'], $this->refusal(fn () => PartyFields::country('country', $bad)), $bad);
        }
    }

    public function test_a_tax_id_loses_its_spaces_and_is_put_in_capitals(): void
    {
        $this->assertSame('1234567/A/M/000', PartyFields::taxId('tax_id', ' 1234567 / a / m / 000 '));
        $this->assertSame('1234567A', PartyFields::taxId('tax_id', '1234567a'));
        $this->assertNull(PartyFields::taxId('tax_id', '   '));

        foreach (['ab', 'A$B', 'AB#12', str_repeat('A', 31)] as $bad) {
            $this->assertSame(['tax_id', 'bad_format'], $this->refusal(fn () => PartyFields::taxId('tax_id', $bad)), $bad);
        }
    }
}
