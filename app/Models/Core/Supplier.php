<?php

namespace App\Models\Core;

use App\Domain\Core\Parties\PartyType;
use Database\Factories\Core\SupplierFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /** @return list<string> */
    public function getFillable(): array
    {
        return array_merge(parent::getFillable(), ['payment_terms']);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(SupplierRating::class);
    }
}
