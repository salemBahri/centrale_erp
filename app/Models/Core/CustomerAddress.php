<?php

namespace App\Models\Core;

use App\Domain\Core\Parties\AddressKind;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A billing or delivery address of a customer. Created and changed through AddCustomerAddress and UpdateCustomerAddress. */
class CustomerAddress extends Model
{
    use Auditable;

    protected $fillable = ['kind', 'label', 'address_line', 'city', 'governorate', 'country', 'is_default', 'is_active'];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['kind' => AddressKind::class, 'is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
