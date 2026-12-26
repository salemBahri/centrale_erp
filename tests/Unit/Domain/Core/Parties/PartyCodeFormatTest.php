<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Core\Parties;

use App\Domain\Core\Exceptions\InvalidParty;
use App\Domain\Core\Parties\PartyCodeFormat;
use App\Domain\Core\Parties\PartyType;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\Ports\SettingsReader;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class PartyCodeFormatTest extends TestCase
{
    use WorkflowTestHelpers;

    /** @param array<string, string> $values */
    private function settings(array $values): SettingsReader
    {
        return new class($values) implements SettingsReader {
            /** @param array<string, string> $values */
            public function __construct(private array $values) {}

            public function getString(string $key): ?string
            {
                return $this->values[$key] ?? null;
            }
        };
    }

    public function test_a_code_is_the_prefix_and_a_padded_number(): void
    {
        $this->assertSame('CLI-00001', (new PartyCodeFormat('CLI', 5))->code(1));
        $this->assertSame('FOU-00042', (new PartyCodeFormat('FOU', 5))->code(42));
        $this->assertSame('CLI-100000', (new PartyCodeFormat('CLI', 5))->code(100000));
        $this->assertSame('CLI-0007', (new PartyCodeFormat('CLI', 4))->code(7));
    }

    public function test_the_prefix_must_be_one_to_six_capitals_or_digits(): void
    {
        foreach (['cli', 'CL I', '', 'ABCDEFG', 'C-1'] as $bad) {
            $this->assertDomainError(InvalidParty::CODE, fn () => new PartyCodeFormat($bad, 5));
        }
    }

    public function test_the_width_must_be_between_three_and_eight(): void
    {
        foreach ([0, 2, 9] as $bad) {
            $this->assertDomainError(InvalidParty::CODE, fn () => new PartyCodeFormat('CLI', $bad));
        }

        $this->assertSame(3, (new PartyCodeFormat('CLI', 3))->width);
        $this->assertSame(8, (new PartyCodeFormat('CLI', 8))->width);
    }

    public function test_the_sequence_starts_at_one(): void
    {
        $this->assertDomainError(InvalidParty::CODE, fn () => (new PartyCodeFormat('CLI', 5))->code(0));
    }

    public function test_the_counter_belongs_to_the_prefix(): void
    {
        $this->assertSame('party:CLI', (new PartyCodeFormat('CLI', 5))->sequenceKey());
        $this->assertSame((new PartyCodeFormat('X1', 5))->sequenceKey(), (new PartyCodeFormat('X1', 7))->sequenceKey());
    }

    public function test_it_reads_the_prefix_of_each_list_and_the_width_from_the_settings(): void
    {
        $settings = $this->settings([
            'customer_code_prefix' => 'CL',
            'supplier_code_prefix' => 'SU',
            'party_code_width' => '6',
        ]);

        $this->assertSame('CL-000001', PartyCodeFormat::forType(PartyType::Customer, $settings)->code(1));
        $this->assertSame('SU-000001', PartyCodeFormat::forType(PartyType::Supplier, $settings)->code(1));
    }

    public function test_a_missing_setting_is_reported_not_guessed(): void
    {
        $this->assertDomainError(SettingMissing::CODE, fn () => PartyCodeFormat::forType(PartyType::Customer, $this->settings(['party_code_width' => '5'])));
        $this->assertDomainError(SettingMissing::CODE, fn () => PartyCodeFormat::forType(PartyType::Customer, $this->settings(['customer_code_prefix' => 'CLI'])));
    }
}
