<?php

declare(strict_types=1);

namespace App\Domain\Shared\Quantity;

use App\Domain\Shared\Decimal\RoundingStrategy;
use App\Domain\Shared\Exceptions\IncompatibleUnits;

/**
 * Converts a quantity into another unit of the same category. The result
 * has the quantity scale (4 decimals). When the exact result has more
 * decimals, a RoundingStrategy must be given (decision O6); without one the
 * conversion is refused rather than silently rounded.
 */
final class UnitConverter
{
    private const WORKING_SCALE = 24;

    public function __construct(private readonly UnitCatalog $catalog) {}

    public function convert(Quantity $quantity, Unit $target, ?RoundingStrategy $rounding = null): Quantity
    {
        $from = $this->catalog->get($quantity->unit());
        $to = $this->catalog->get($target);

        if ($from->category !== $to->category) {
            throw IncompatibleUnits::between($from->unit, $to->unit);
        }

        if ($from->unit->equals($to->unit)) {
            return $quantity;
        }

        $inBase = bcmul($quantity->value(), $from->factorToBase, self::WORKING_SCALE);
        $converted = bcdiv($inBase, $to->factorToBase, self::WORKING_SCALE);

        return Quantity::of($converted, $target, $rounding);
    }
}
