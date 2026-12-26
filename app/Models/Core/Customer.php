<?php

namespace App\Models\Core;

use App\Domain\Core\Parties\PartyType;
use Database\Factories\Core\CustomerFactory;

class Customer extends Party
{
    protected $table = 'customers';

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }

    public function partyType(): PartyType
    {
        return PartyType::Customer;
    }
}
