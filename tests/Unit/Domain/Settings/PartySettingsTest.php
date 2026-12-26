<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Settings;

use App\Domain\Core\Parties\PartyCodeFormat;
use App\Domain\Settings\SettingCatalog;
use App\Domain\Settings\SettingType;
use App\Domain\Shared\Exceptions\InvalidSettingValue;
use App\Domain\Shared\SettingKey;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class PartySettingsTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_the_prefixes_and_the_width_are_settings_with_their_defaults(): void
    {
        $customer = SettingCatalog::find(SettingKey::CUSTOMER_CODE_PREFIX);
        $supplier = SettingCatalog::find(SettingKey::SUPPLIER_CODE_PREFIX);
        $width = SettingCatalog::find(SettingKey::PARTY_CODE_WIDTH);

        $this->assertSame('CLI', $customer->default);
        $this->assertSame('FOU', $supplier->default);
        $this->assertSame('5', $width->default);
        $this->assertSame(SettingType::Text, $customer->type);
        $this->assertSame(SettingType::Integer, $width->type);
        $this->assertSame((string) PartyCodeFormat::MIN_WIDTH, $width->min);
        $this->assertSame((string) PartyCodeFormat::MAX_WIDTH, $width->max);
    }

    public function test_a_prefix_is_stored_in_capitals_and_a_bad_one_is_refused(): void
    {
        $customer = SettingCatalog::find(SettingKey::CUSTOMER_CODE_PREFIX);

        $this->assertSame('CL', $customer->normalize(' cl '));

        foreach (['C L', '', 'TOOLONGPREFIX', 'C-1'] as $bad) {
            $this->assertDomainError(InvalidSettingValue::CODE, fn () => $customer->normalize($bad));
        }
    }

    public function test_the_width_stays_within_its_limits(): void
    {
        $width = SettingCatalog::find(SettingKey::PARTY_CODE_WIDTH);

        $this->assertSame('3', $width->normalize('3'));
        $this->assertSame('8', $width->normalize('8'));

        foreach (['2', '9', 'x'] as $bad) {
            $this->assertDomainError(InvalidSettingValue::CODE, fn () => $width->normalize($bad));
        }
    }
}
