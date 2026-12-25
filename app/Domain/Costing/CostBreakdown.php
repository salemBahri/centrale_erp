<?php

declare(strict_types=1);

namespace App\Domain\Costing;

use App\Domain\Shared\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Money\Currency;
use App\Domain\Shared\Money\Money;

/**
 * Materials + time (+ an optional subcontract amount) of one OF, or of
 * several combined. Informational only: it never produces a price or a
 * margin.
 */
final readonly class CostBreakdown
{
    /**
     * @param list<MaterialCostLine> $materialLines
     * @param list<TimeCostLine> $timeLines
     */
    public function __construct(
        public Currency $currency,
        public array $materialLines,
        public array $timeLines,
        public Money $subcontract,
    ) {
        foreach ([...array_map(static fn (MaterialCostLine $l): Money => $l->cost, $materialLines),
            ...array_map(static fn (TimeCostLine $l): Money => $l->cost, $timeLines),
            $subcontract] as $money) {
            if ($money->currency() !== $currency) {
                throw CurrencyMismatch::between($money->currency(), $currency);
            }
        }
    }

    public function materials(): Money
    {
        $sum = Money::zero($this->currency);

        foreach ($this->materialLines as $line) {
            $sum = $sum->add($line->cost);
        }

        return $sum;
    }

    public function labor(): Money
    {
        $sum = Money::zero($this->currency);

        foreach ($this->timeLines as $line) {
            $sum = $sum->add($line->cost);
        }

        return $sum;
    }

    public function total(): Money
    {
        return $this->materials()->add($this->labor())->add($this->subcontract);
    }

    /**
     * Adds several OF breakdowns (e.g. every OF of an order).
     *
     * @param list<CostBreakdown> $parts
     */
    public static function combine(Currency $currency, array $parts): self
    {
        $materials = [];
        $times = [];
        $subcontract = Money::zero($currency);

        foreach ($parts as $part) {
            if ($part->currency !== $currency) {
                throw CurrencyMismatch::between($part->currency, $currency);
            }

            $materials = [...$materials, ...$part->materialLines];
            $times = [...$times, ...$part->timeLines];
            $subcontract = $subcontract->add($part->subcontract);
        }

        return new self($currency, $materials, $times, $subcontract);
    }
}
