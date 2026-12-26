<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Core\Parties;

use App\Domain\Core\Exceptions\InvalidParty;
use App\Domain\Core\Parties\ContactProfile;
use App\Domain\Core\Parties\PartyKind;
use App\Domain\Core\Parties\PartyProfile;
use PHPUnit\Framework\TestCase;

final class PartyProfileTest extends TestCase
{
    private function fieldOf(callable $call): string
    {
        try {
            $call();
        } catch (InvalidParty $e) {
            return $e->context()['field'];
        }

        $this->fail('Expected a refusal.');
    }

    public function test_a_full_profile_is_cleaned(): void
    {
        $profile = PartyProfile::of(
            ' Meubles Ben Ali ',
            PartyKind::Company,
            ' +216 74 222 333 ',
            ' Contact@BenAli.TN ',
            ' 12 rue de la Liberté ',
            ' Sfax ',
            ' Sfax ',
            ' tn ',
            ' 1234567 / a / m / 000 ',
            ' Paie à 30 jours ',
        );

        $this->assertSame('Meubles Ben Ali', $profile->name);
        $this->assertSame(PartyKind::Company, $profile->kind);
        $this->assertSame('+216 74 222 333', $profile->phone);
        $this->assertSame('contact@benali.tn', $profile->email);
        $this->assertSame('12 rue de la Liberté', $profile->addressLine);
        $this->assertSame('Sfax', $profile->city);
        $this->assertSame('Sfax', $profile->governorate);
        $this->assertSame('TN', $profile->country);
        $this->assertSame('1234567/A/M/000', $profile->taxId);
        $this->assertSame('Paie à 30 jours', $profile->notes);
    }

    public function test_only_the_name_and_the_kind_are_needed(): void
    {
        $profile = PartyProfile::of('Amel', PartyKind::Individual);

        $this->assertSame('Amel', $profile->name);
        $this->assertSame(PartyKind::Individual, $profile->kind);
        $this->assertNull($profile->phone);
        $this->assertNull($profile->email);
        $this->assertNull($profile->addressLine);
        $this->assertNull($profile->city);
        $this->assertNull($profile->governorate);
        $this->assertNull($profile->country);
        $this->assertNull($profile->taxId);
        $this->assertNull($profile->notes);
    }

    public function test_empty_text_becomes_not_given(): void
    {
        $profile = PartyProfile::of('Amel', PartyKind::Individual, '', '  ', '', '', '', '', '', '');

        $this->assertNull($profile->phone);
        $this->assertNull($profile->email);
        $this->assertNull($profile->taxId);
        $this->assertNull($profile->notes);
    }

    public function test_the_refusal_names_the_field(): void
    {
        $k = PartyKind::Company;

        $this->assertSame('name', $this->fieldOf(fn () => PartyProfile::of('', $k)));
        $this->assertSame('phone', $this->fieldOf(fn () => PartyProfile::of('A', $k, 'abc')));
        $this->assertSame('email', $this->fieldOf(fn () => PartyProfile::of('A', $k, null, 'nope')));
        $this->assertSame('address_line', $this->fieldOf(fn () => PartyProfile::of('A', $k, null, null, str_repeat('x', 151))));
        $this->assertSame('city', $this->fieldOf(fn () => PartyProfile::of('A', $k, null, null, null, str_repeat('x', 101))));
        $this->assertSame('governorate', $this->fieldOf(fn () => PartyProfile::of('A', $k, null, null, null, null, str_repeat('x', 101))));
        $this->assertSame('country', $this->fieldOf(fn () => PartyProfile::of('A', $k, null, null, null, null, null, 'TUN')));
        $this->assertSame('tax_id', $this->fieldOf(fn () => PartyProfile::of('A', $k, null, null, null, null, null, null, 'a')));
        $this->assertSame('notes', $this->fieldOf(fn () => PartyProfile::of('A', $k, null, null, null, null, null, null, null, str_repeat('x', 2001))));
    }

    public function test_a_contact_is_cleaned_the_same_way(): void
    {
        $contact = ContactProfile::of(' Salma ', ' Achats ', '+216 71 000 111', ' S@X.COM ');

        $this->assertSame('Salma', $contact->name);
        $this->assertSame('Achats', $contact->role);
        $this->assertSame('+216 71 000 111', $contact->phone);
        $this->assertSame('s@x.com', $contact->email);
    }

    public function test_a_contact_needs_only_a_name(): void
    {
        $contact = ContactProfile::of('Salma');

        $this->assertNull($contact->role);
        $this->assertNull($contact->phone);
        $this->assertNull($contact->email);
    }

    public function test_a_contact_refusal_names_the_field(): void
    {
        $this->assertSame('name', $this->fieldOf(fn () => ContactProfile::of(' ')));
        $this->assertSame('role', $this->fieldOf(fn () => ContactProfile::of('S', str_repeat('x', 101))));
        $this->assertSame('phone', $this->fieldOf(fn () => ContactProfile::of('S', null, 'zz')));
        $this->assertSame('email', $this->fieldOf(fn () => ContactProfile::of('S', null, null, 'zz')));
    }
}
