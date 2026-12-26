<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory\Items;

use App\Domain\Inventory\Exceptions\InvalidItem;
use App\Domain\Inventory\Items\ItemCodeFormat;
use App\Domain\Inventory\Items\ItemType;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\Ports\SettingsReader;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class ItemCodeFormatTest extends TestCase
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
        $format = new ItemCodeFormat('FAB', 5);

        $this->assertSame('FAB-00001', $format->code(1));
        $this->assertSame('FAB-00042', $format->code(42));
        $this->assertSame('FAB-99999', $format->code(99999));
    }

    public function test_a_number_longer_than_the_width_is_kept_whole(): void
    {
        $this->assertSame('FAB-100000', (new ItemCodeFormat('FAB', 5))->code(100000));
    }

    public function test_the_width_changes_the_padding(): void
    {
        $this->assertSame('ACC-0007', (new ItemCodeFormat('ACC', 4))->code(7));
        $this->assertSame('ACC-00000007', (new ItemCodeFormat('ACC', 8))->code(7));
    }

    public function test_the_prefix_must_be_one_to_six_capitals_or_digits(): void
    {
        foreach (['fab', 'FA B', 'FAB-', '', 'ABCDEFG', 'ÉTÉ', 'F_B'] as $bad) {
            $this->assertDomainError(InvalidItem::CODE, fn () => new ItemCodeFormat($bad, 5));
        }

        $this->assertSame('A1', (new ItemCodeFormat('A1', 5))->prefix);
        $this->assertSame('ABCDEF', (new ItemCodeFormat('ABCDEF', 5))->prefix);
    }

    public function test_the_width_must_be_between_three_and_eight(): void
    {
        foreach ([0, 2, 9, 20, -1] as $bad) {
            $this->assertDomainError(InvalidItem::CODE, fn () => new ItemCodeFormat('FAB', $bad));
        }

        $this->assertSame(3, (new ItemCodeFormat('FAB', 3))->width);
        $this->assertSame(8, (new ItemCodeFormat('FAB', 8))->width);
    }

    public function test_the_sequence_starts_at_one(): void
    {
        foreach ([0, -5] as $bad) {
            $this->assertDomainError(InvalidItem::CODE, fn () => (new ItemCodeFormat('FAB', 5))->code($bad));
        }
    }

    public function test_the_counter_belongs_to_the_prefix_not_to_the_type(): void
    {
        $this->assertSame('item:FAB', (new ItemCodeFormat('FAB', 5))->sequenceKey());
        $this->assertSame(
            (new ItemCodeFormat('ACC', 5))->sequenceKey(),
            (new ItemCodeFormat('ACC', 7))->sequenceKey(),
        );
    }

    public function test_the_setting_key_of_a_prefix_names_the_type(): void
    {
        $this->assertSame('item_code_prefix_fabric', ItemCodeFormat::prefixSettingKey(ItemType::Fabric));
        $this->assertSame('item_code_prefix_finished_product', ItemCodeFormat::prefixSettingKey(ItemType::FinishedProduct));
    }

    public function test_it_reads_the_prefix_and_the_width_from_the_settings(): void
    {
        $format = ItemCodeFormat::forType(ItemType::Fabric, $this->settings([
            'item_code_prefix_fabric' => 'TIS',
            'item_code_width' => '6',
        ]));

        $this->assertSame('TIS-000001', $format->code(1));
    }

    public function test_a_missing_setting_is_reported_not_guessed(): void
    {
        $this->assertDomainError(SettingMissing::CODE, fn () => ItemCodeFormat::forType(ItemType::Fabric, $this->settings([
            'item_code_width' => '5',
        ])));

        $this->assertDomainError(SettingMissing::CODE, fn () => ItemCodeFormat::forType(ItemType::Fabric, $this->settings([
            'item_code_prefix_fabric' => 'FAB',
        ])));
    }

    public function test_a_stored_value_that_is_not_valid_is_refused(): void
    {
        $this->assertDomainError(InvalidItem::CODE, fn () => ItemCodeFormat::forType(ItemType::Fabric, $this->settings([
            'item_code_prefix_fabric' => 'fab',
            'item_code_width' => '5',
        ])));

        $this->assertDomainError(InvalidItem::CODE, fn () => ItemCodeFormat::forType(ItemType::Fabric, $this->settings([
            'item_code_prefix_fabric' => 'FAB',
            'item_code_width' => 'abc',
        ])));
    }
}
