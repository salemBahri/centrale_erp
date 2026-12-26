<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Core\Parties;

use App\Domain\Core\Parties\PartyType;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;

final class PartyTypeViewPermissionTest extends TestCase
{
    public function test_each_list_has_its_own_view_permission_apart_from_the_manage_one(): void
    {
        $this->assertSame(Permission::CUSTOMERS_VIEW, PartyType::Customer->viewPermission());
        $this->assertSame(Permission::SUPPLIERS_VIEW, PartyType::Supplier->viewPermission());
        $this->assertNotSame(PartyType::Customer->viewPermission(), PartyType::Customer->managePermission());
        $this->assertNotSame(PartyType::Customer->viewPermission(), PartyType::Supplier->viewPermission());
    }
}
