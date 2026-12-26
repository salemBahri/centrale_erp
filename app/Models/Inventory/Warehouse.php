<?php

namespace App\Models\Inventory;

use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Models\Concerns\Auditable;
use Database\Factories\Inventory\WarehouseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Created and changed through App\Actions\Inventory\CreateWarehouse and
 * UpdateWarehouse. The warehouse is the unit stock is tracked in.
 */
class Warehouse extends Model
{
    use Auditable;
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'kind',
        'is_active',
    ];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'kind' => WarehouseKind::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): WarehouseFactory
    {
        return WarehouseFactory::new();
    }
}
