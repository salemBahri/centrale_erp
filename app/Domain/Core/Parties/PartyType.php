<?php

declare(strict_types=1);

namespace App\Domain\Core\Parties;

use App\Domain\Shared\Permission;
use App\Domain\Shared\SettingKey;

/** Customers and suppliers are two separate lists: a firm that is both is entered in each. */
enum PartyType: string
{
    case Customer = 'customer';
    case Supplier = 'supplier';

    public function defaultPrefix(): string
    {
        return match ($this) {
            self::Customer => 'CLI',
            self::Supplier => 'FOU',
        };
    }

    public function prefixSettingKey(): string
    {
        return match ($this) {
            self::Customer => SettingKey::CUSTOMER_CODE_PREFIX,
            self::Supplier => SettingKey::SUPPLIER_CODE_PREFIX,
        };
    }

    public function viewPermission(): string
    {
        return match ($this) {
            self::Customer => Permission::CUSTOMERS_VIEW,
            self::Supplier => Permission::SUPPLIERS_VIEW,
        };
    }

    public function managePermission(): string
    {
        return match ($this) {
            self::Customer => Permission::CUSTOMERS_MANAGE,
            self::Supplier => Permission::SUPPLIERS_MANAGE,
        };
    }
}
