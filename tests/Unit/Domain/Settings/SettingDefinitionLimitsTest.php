<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Settings;

use App\Domain\Settings\SettingDefinition;
use App\Domain\Settings\SettingType;
use App\Domain\Shared\Exceptions\InvalidSettingValue;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class SettingDefinitionLimitsTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_a_number_can_have_a_maximum(): void
    {
        $width = new SettingDefinition('w', 'g', SettingType::Integer, '5', [], '3', '8');

        $this->assertSame('3', $width->normalize('3'));
        $this->assertSame('8', $width->normalize('8'));

        foreach (['2', '9', '100'] as $bad) {
            $this->assertDomainError(InvalidSettingValue::CODE, fn () => $width->normalize($bad));
        }
    }

    public function test_a_decimal_maximum_is_enforced_too(): void
    {
        $rate = new SettingDefinition('r', 'g', SettingType::Decimal, '1', [], '0', '100');

        $this->assertSame('100', $rate->normalize('100'));
        $this->assertDomainError(InvalidSettingValue::CODE, fn () => $rate->normalize('100.01'));
    }

    public function test_a_text_can_be_held_to_a_pattern(): void
    {
        $code = new SettingDefinition('c', 'g', SettingType::Text, 'ABC', [], null, null, '/^[A-Z0-9]{1,6}$/');

        $this->assertSame('AB12', $code->normalize(' AB12 '));

        foreach (['ab12', 'AB 12', 'ABCDEFG', 'AB-1'] as $bad) {
            $this->assertDomainError(InvalidSettingValue::CODE, fn () => $code->normalize($bad));
        }
    }

    public function test_a_text_can_be_stored_in_capitals(): void
    {
        $code = new SettingDefinition('c', 'g', SettingType::Text, 'ABC', [], null, null, '/^[A-Z0-9]{1,6}$/', true);

        $this->assertSame('TIS', $code->normalize(' tis '));
        $this->assertSame('A1B2', $code->normalize('a1b2'));
        $this->assertDomainError(InvalidSettingValue::CODE, fn () => $code->normalize('t i s'));
    }

    public function test_capitals_apply_to_text_only(): void
    {
        $choice = new SettingDefinition('p', 'g', SettingType::Choice, 'warn', ['off', 'warn'], null, null, null, true);

        $this->assertSame('warn', $choice->normalize('WARN'));
    }

    public function test_the_new_limits_are_optional(): void
    {
        $text = new SettingDefinition('t', 'g', SettingType::Text, 'x');

        $this->assertSame('anything goes', $text->normalize(' anything goes '));
    }
}
