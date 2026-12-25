<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Inventory\Rules\OverconsumptionConfig;
use App\Domain\Inventory\Rules\OverconsumptionEvaluator;
use App\Domain\Shared\Quantity\Quantity;
use InvalidArgumentException;

/**
 * Planned vs actual, shown before an OF is closed. Variance = actual -
 * planned (positive means more was used). It is informational: it never
 * changes a price or a margin.
 */
final readonly class VarianceReport
{
    /** @param list<MaterialVariance> $materials */
    public function __construct(
        public array $materials,
        public int $plannedMinutes,
        public int $actualMinutes,
    ) {}

    /**
     * @param array<int, Quantity> $planned
     * @param array<int, Quantity> $actual
     */
    public static function build(array $planned, array $actual, int $plannedMinutes, int $actualMinutes, ?OverconsumptionConfig $config = null): self
    {
        if ($plannedMinutes < 0 || $actualMinutes < 0) {
            throw new InvalidArgumentException('Minutes cannot be negative.');
        }

        $ids = array_values(array_unique(array_merge(array_keys($planned), array_keys($actual))));
        sort($ids);

        $evaluator = new OverconsumptionEvaluator();
        $lines = [];

        foreach ($ids as $id) {
            $p = $planned[$id] ?? null;
            $a = $actual[$id] ?? null;
            $unit = ($p ?? $a)->unit();
            $p ??= Quantity::zero($unit);
            $a ??= Quantity::zero($unit);

            $lines[] = new MaterialVariance(
                $id,
                $p,
                $a,
                $a->subtract($p),
                $config === null ? null : $evaluator->evaluate($p, $a, $config)->exceedsThreshold(),
            );
        }

        return new self($lines, $plannedMinutes, $actualMinutes);
    }

    public function timeVarianceMinutes(): int
    {
        return $this->actualMinutes - $this->plannedMinutes;
    }

    public function hasOverconsumption(): bool
    {
        foreach ($this->materials as $line) {
            if ($line->exceedsThreshold === true) {
                return true;
            }
        }

        return false;
    }
}
