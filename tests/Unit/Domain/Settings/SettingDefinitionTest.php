<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Settings;

use App\Domain\Settings\SettingDefinition;
use App\Domain\Settings\SettingType;
use App\Domain\Shared\Exceptions\InvalidSettingValue;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class SettingDefinitionTest extends TestCase
{
    use WorkflowTestHelpers;

    private function def(SettingType $type, string $default = '1', array $options = [], ?string $min = null): SettingDefinition
    {
        return new SettingDefinition('some.key', 'group', $type, $default, $options, $min);
    }

    private function assertRejected(SettingDefinition $definition, string $raw): void
    {
        $this->assertDomainError(InvalidSettingValue::CODE, fn () => $definition->normalize($raw));
    }

    public function test_a_decimal_accepts_numbers_and_enforces_its_minimum(): void
    {
        $percent = $this->def(SettingType::Decimal, '10', [], '0');

        $this->assertSame('10', $percent->normalize('10'));
        $this->assertSame('25.5', $percent->normalize(' 25.5 '));
        $this->assertSame('0', $percent->normalize('0'));

        foreach (['-0.1', '-5', 'abc', '', '1,5', '1e3', '.5'] as $bad) {
            $this->assertRejected($percent, $bad);
        }
    }

    public function test_an_integer_accepts_whole_numbers_only(): void
    {
        $int = $this->def(SettingType::Integer, '5', [], '1');

        $this->assertSame('7', $int->normalize('7'));

        foreach (['0', '1.5', 'x', ''] as $bad) {
            $this->assertRejected($int, $bad);
        }
    }

    public function test_a_choice_accepts_its_options_in_any_case_and_stores_lower_case(): void
    {
        $choice = $this->def(SettingType::Choice, 'warn', ['off', 'warn', 'block']);

        $this->assertSame('block', $choice->normalize(' BLOCK '));
        $this->assertSame('warn', $choice->normalize('Warn'));

        foreach (['maybe', '', 'blocked'] as $bad) {
            $this->assertRejected($choice, $bad);
        }
    }

    public function test_a_boolean_is_stored_as_one_or_zero(): void
    {
        $bool = $this->def(SettingType::Boolean, '0');

        $this->assertSame('1', $bool->normalize('true'));
        $this->assertSame('1', $bool->normalize('1'));
        $this->assertSame('0', $bool->normalize('FALSE'));
        $this->assertSame('0', $bool->normalize('0'));
        $this->assertRejected($bool, 'yes');
    }

    public function test_a_text_setting_cannot_be_empty(): void
    {
        $text = $this->def(SettingType::Text, 'x');

        $this->assertSame('hello', $text->normalize('  hello '));
        $this->assertRejected($text, '   ');
    }

    public function test_the_error_names_the_setting_and_the_rejected_value(): void
    {
        try {
            $this->def(SettingType::Choice, 'a', ['a', 'b'])->normalize('zzz');
            $this->fail('Expected a rejection.');
        } catch (InvalidSettingValue $e) {
            $this->assertSame('some.key', $e->context()['key']);
            $this->assertSame('zzz', $e->context()['value']);
        }
    }
}
