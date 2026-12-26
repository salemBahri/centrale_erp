<?php

namespace App\Models\Inventory;

use App\Domain\Inventory\Items\ItemNames;
use App\Domain\Inventory\Items\ItemType;
use App\Models\Concerns\Auditable;
use App\Models\Core\UnitOfMeasure;
use Database\Factories\Inventory\ItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Created and changed through App\Actions\Inventory\CreateItem and
 * UpdateItem. The code, the type and the unit are fixed once the item exists.
 */
class Item extends Model
{
    use Auditable;
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'unit_id',
        'names',
        'can_be_purchased',
        'can_be_sold',
        'tracks_stock',
        'sale_price',
        'standard_cost',
        'is_active',
    ];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'type' => ItemType::class,
            'names' => 'array',
            'can_be_purchased' => 'boolean',
            'can_be_sold' => 'boolean',
            'tracks_stock' => 'boolean',
            'sale_price' => 'decimal:3',
            'standard_cost' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): ItemFactory
    {
        return ItemFactory::new();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class, 'unit_id');
    }

    /** The name in the given language (default: the current one), else the first one available. */
    public function displayName(?string $locale = null): string
    {
        return (new ItemNames($this->names))->forLocale($locale ?? app()->getLocale());
    }
}
