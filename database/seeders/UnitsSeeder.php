<?php

namespace Database\Seeders;

use App\Domain\Shared\Quantity\StandardUnits;
use App\Models\Core\UnitOfMeasure;
use Illuminate\Database\Seeder;

class UnitsSeeder extends Seeder
{
    /** Digits kept after the decimal point, per standard unit. */
    public const DECIMALS = ['pce' => 0, 'm' => 3, 'ml' => 3, 'cm' => 1, 'mm' => 0, 'm2' => 3, 'm3' => 3, 'l' => 3, 'kg' => 3, 'g' => 0];

    /** Display data per unit code: symbol and the name in each language. */
    public const DISPLAY = [
        'pce' => ['symbol' => 'pce', 'names' => ['ar' => 'قطعة', 'fr' => 'Pièce', 'en' => 'Piece']],
        'm' => ['symbol' => 'm', 'names' => ['ar' => 'متر', 'fr' => 'Mètre', 'en' => 'Metre']],
        'ml' => ['symbol' => 'ml', 'names' => ['ar' => 'متر طولي', 'fr' => 'Mètre linéaire', 'en' => 'Linear metre']],
        'cm' => ['symbol' => 'cm', 'names' => ['ar' => 'سنتيمتر', 'fr' => 'Centimètre', 'en' => 'Centimetre']],
        'mm' => ['symbol' => 'mm', 'names' => ['ar' => 'مليمتر', 'fr' => 'Millimètre', 'en' => 'Millimetre']],
        'm2' => ['symbol' => 'm²', 'names' => ['ar' => 'متر مربع', 'fr' => 'Mètre carré', 'en' => 'Square metre']],
        'm3' => ['symbol' => 'm³', 'names' => ['ar' => 'متر مكعب', 'fr' => 'Mètre cube', 'en' => 'Cubic metre']],
        'l' => ['symbol' => 'l', 'names' => ['ar' => 'لتر', 'fr' => 'Litre', 'en' => 'Litre']],
        'kg' => ['symbol' => 'kg', 'names' => ['ar' => 'كيلوغرام', 'fr' => 'Kilogramme', 'en' => 'Kilogram']],
        'g' => ['symbol' => 'g', 'names' => ['ar' => 'غرام', 'fr' => 'Gramme', 'en' => 'Gram']],
    ];

    /**
     * Adds the standard units that are missing. An existing unit is never
     * touched: it may already be used, or renamed by an administrator.
     */
    public function run(): void
    {
        foreach (StandardUnits::all() as $definition) {
            $code = $definition->unit->code;

            if (UnitOfMeasure::where('code', $code)->exists()) {
                continue;
            }

            UnitOfMeasure::create([
                'code' => $code,
                'category' => $definition->category->value,
                'factor_to_base' => $definition->factorToBase,
                'base_category' => $definition->isBase ? $definition->category->value : null,
                'symbol' => self::DISPLAY[$code]['symbol'],
                'decimals' => self::DECIMALS[$code] ?? 3,
                'names' => self::DISPLAY[$code]['names'],
                'is_active' => true,
            ]);
        }
    }
}
