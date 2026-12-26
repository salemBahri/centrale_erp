<?php

namespace App\Models\Core;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A rating given to a supplier: who gave it, when, how many stars. Only added through RateSupplier. */
class SupplierRating extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['stars', 'note', 'rated_by'];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['stars' => 'integer'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function rater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rated_by');
    }
}
