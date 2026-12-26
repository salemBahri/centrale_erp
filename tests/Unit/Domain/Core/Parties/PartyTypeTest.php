<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Core\Parties;

use App\Domain\Core\Parties\PartyCodeFormat;
use App\Domain\Core\Parties\PartyKind;
use App\Domain\Core\Parties\PartyType;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;

final class PartyTypeTest extends TestCase
{
    public function test_customers_and_suppliers_are_two_separate_types(): void
    {
        $this->assertSame(['customer', 'supplier'], array_map(fn (PartyType $t) => $t->value, PartyType::cases()));
    }

    public function test_each_type_has_its_default_prefix(): void
    {
        $this->assertSame('CLI', PartyType::Customer->defaultPrefix());
        $this->assertSame('FOU', PartyType::Supplier->defaultPrefix());

        foreach (PartyType::cases() as $type) {
            $this->assertSame(1, preg_match(PartyCodeFormat::PREFIX_PATTERN, $type->defaultPrefix()));
        }
    }

    public function test_each_type_has_its_own_setting_and_permission(): void
    {
        $this->assertSame('customer_code_prefix', PartyType::Customer->prefixSettingKey());
        $this->assertSame('supplier_code_prefix', PartyType::Supplier->prefixSettingKey());
        $this->assertSame(Permission::CUSTOMERS_MANAGE, PartyType::Customer->managePermission());
        $this->assertSame(Permission::SUPPLIERS_MANAGE, PartyType::Supplier->managePermission());
        $this->assertNotSame(PartyType::Customer->managePermission(), PartyType::Supplier->managePermission());
    }

    public function test_a_party_is_a_company_or_a_person(): void
    {
        $this->assertSame(['company', 'individual', 'architect', 'shop'], array_map(fn (PartyKind $k) => $k->value, PartyKind::cases()));
    }
}
