<?php

namespace App\Models\Core;

use App\Domain\Shared\Quantity\UnitLabels;
use App\Models\Concerns\Auditable;
use App\Support\Units\DatabaseUnitCatalog;
use Illuminate\Database\Eloquent\Model;

class UnitOfMeasure extends Model
{
    use Auditable;

    protected $table = 'units';

    protected $fillable = [
        'code',
        'category',
        'factor_to_base',
        'base_category',
        'symbol',
        'decimals',
        'names',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'factor_to_base' => 'decimal:8',
            'decimals' => 'integer',
            'names' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static fn () => app(DatabaseUnitCatalog::class)->forget());
        static::deleted(static fn () => app(DatabaseUnitCatalog::class)->forget());
    }

    public function isBase(): bool
    {
        return $this->base_category !== null;
    }

    /** The name in the given language (default: the current one), else the first one available. */
    public function displayName(?string $locale = null): string
    {
        return UnitLabels::of($this->code, $this->names, $this->symbol)->forLocale($locale ?? app()->getLocale());
    }
}
