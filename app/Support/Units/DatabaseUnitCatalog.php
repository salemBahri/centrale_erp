<?php

namespace App\Support\Units;

use App\Domain\Shared\Quantity\Unit;
use App\Domain\Shared\Quantity\UnitCatalog;
use App\Domain\Shared\Quantity\UnitCategory;
use App\Domain\Shared\Quantity\UnitConverter;
use App\Domain\Shared\Quantity\UnitDefinition;
use App\Models\Core\UnitOfMeasure;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the domain's UnitCatalog from the units table. Inactive units are
 * included: old documents still convert. The cache is cleared whenever a
 * unit is saved or deleted.
 */
final class DatabaseUnitCatalog
{
    private const CACHE_KEY = 'rabt.units';

    public function catalog(): UnitCatalog
    {
        $rows = Cache::rememberForever(
            self::CACHE_KEY,
            static fn (): array => UnitOfMeasure::query()
                ->orderBy('id')
                ->get()
                ->map(static fn (UnitOfMeasure $u): array => [
                    'code' => $u->code,
                    'category' => $u->category,
                    'factor' => $u->factor_to_base,
                    'is_base' => $u->isBase(),
                ])
                ->all(),
        );

        return new UnitCatalog(array_map(
            static fn (array $row): UnitDefinition => new UnitDefinition(
                new Unit($row['code']),
                UnitCategory::from($row['category']),
                $row['factor'],
                $row['is_base'],
            ),
            $rows,
        ));
    }

    public function converter(): UnitConverter
    {
        return new UnitConverter($this->catalog());
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
