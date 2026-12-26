<?php

namespace App\Models\Core;

use App\Domain\Core\Parties\AdvanceType;
use App\Domain\Core\Parties\PartyType;
use App\Domain\Core\Parties\SalesChannel;
use Database\Factories\Core\CustomerFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /** @return list<string> */
    public function getFillable(): array
    {
        return array_merge(parent::getFillable(), ['sales_channel', 'advance_type', 'advance_value']);
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'sales_channel' => SalesChannel::class,
            'advance_type' => AdvanceType::class,
            'advance_value' => 'decimal:3',
        ]);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }
}
