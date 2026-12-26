<?php

namespace App\Models\Core;

use App\Domain\Core\Parties\PartyType;
use Database\Factories\Core\SupplierFactory;

class Supplier extends Party
{
    protected $table = 'suppliers';

    protected static function newFactory(): SupplierFactory
    {
        return SupplierFactory::new();
    }

    public function partyType(): PartyType
    {
        return PartyType::Supplier;
    }
}
