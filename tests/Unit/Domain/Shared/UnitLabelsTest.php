<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Exceptions\InvalidUnitDefinition;
use App\Domain\Shared\Quantity\UnitLabels;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class UnitLabelsTest extends TestCase
{
    use WorkflowTestHelpers;

    private function reasonOf(callable $call): string
    {
        try {
            $call();
        } catch (InvalidUnitDefinition $e) {
            return $e->context()['reason'];
        }

        $this->fail('Expected a refusal.');
    }

    public function test_names_are_trimmed_kept_in_a_fixed_order_and_unknown_languages_dropped(): void
    {
        $labels = UnitLabels::of('yd', ['en' => ' Yard ', 'ar' => 'ياردة', 'de' => 'Yard', 'fr' => '  '], ' yd ');

        $this->assertSame(['ar' => 'ياردة', 'en' => 'Yard'], $labels->names);
        $this->assertSame('yd', $labels->symbol);
    }

    public function test_one_name_is_enough_but_none_is_not(): void
    {
        $this->assertSame(['fr' => 'Pièce'], UnitLabels::of('pce', ['fr' => 'Pièce'], 'pce')->names);

        foreach ([[], ['fr' => ''], ['ar' => ' ', 'en' => null], ['de' => 'Stück']] as $none) {
            $this->assertSame('no_name', $this->reasonOf(fn () => UnitLabels::of('pce', $none, 'pce')));
        }
    }

    public function test_a_name_cannot_be_longer_than_100_characters(): void
    {
        $this->assertSame(100, mb_strlen(UnitLabels::of('x', ['fr' => str_repeat('é', 100)], 'x')->names['fr']));
        $this->assertSame('name_too_long', $this->reasonOf(fn () => UnitLabels::of('x', ['fr' => str_repeat('é', 101)], 'x')));
    }

    public function test_the_symbol_is_one_to_sixteen_characters_without_spaces(): void
    {
        foreach (['m', 'm²', 'm³', 'kg', 'ml', 'مت', str_repeat('x', 16)] as $good) {
            $this->assertSame($good, UnitLabels::of('x', ['en' => 'X'], $good)->symbol);
        }

        foreach (['', '   ', 'm 2', str_repeat('x', 17)] as $bad) {
            $this->assertSame('bad_symbol', $this->reasonOf(fn () => UnitLabels::of('x', ['en' => 'X'], $bad)), $bad);
        }
    }

    public function test_the_refusal_names_the_unit(): void
    {
        $this->assertDomainError(InvalidUnitDefinition::CODE, fn () => UnitLabels::of('yd', [], 'yd'));

        try {
            UnitLabels::of('yd', [], 'yd');
        } catch (InvalidUnitDefinition $e) {
            $this->assertSame('yd', $e->context()['unit']);
        }
    }

    public function test_it_shows_the_name_in_the_asked_language_and_falls_back(): void
    {
        $all = UnitLabels::of('m', ['ar' => 'متر', 'fr' => 'Mètre', 'en' => 'Metre'], 'm');

        $this->assertSame('متر', $all->forLocale('ar'));
        $this->assertSame('Metre', $all->forLocale('en'));
        $this->assertSame('Mètre', $all->forLocale('de'));

        $this->assertSame('Metre', UnitLabels::of('m', ['en' => 'Metre'], 'm')->forLocale('ar'));
        $this->assertSame('متر', UnitLabels::of('m', ['ar' => 'متر', 'en' => 'Metre'], 'm')->forLocale('fr'));
    }
}
