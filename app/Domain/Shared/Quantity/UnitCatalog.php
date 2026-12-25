<?php

declare(strict_types=1);

namespace App\Domain\Shared\Quantity;

use App\Domain\Shared\Exceptions\InvalidUnitDefinition;
use App\Domain\Shared\Exceptions\UnknownUnit;

/**
 * The set of units the company uses. Consistent by construction: no code
 * twice, and every category that has units has exactly one base unit.
 */
final class UnitCatalog
{
    /** @var array<string, UnitDefinition> */
    private readonly array $byCode;

    /** @param list<UnitDefinition> $definitions */
    public function __construct(array $definitions)
    {
        $byCode = [];
        $bases = [];

        foreach ($definitions as $definition) {
            $code = $definition->unit->code;

            if (isset($byCode[$code])) {
                throw InvalidUnitDefinition::duplicate($code);
            }

            $byCode[$code] = $definition;

            if ($definition->isBase) {
                $category = $definition->category->value;

                if (isset($bases[$category])) {
                    throw InvalidUnitDefinition::twoBases($category);
                }

                $bases[$category] = $code;
            }
        }

        foreach ($definitions as $definition) {
            if (!isset($bases[$definition->category->value])) {
                throw InvalidUnitDefinition::noBase($definition->category->value);
            }
        }

        $this->byCode = $byCode;
    }

    public function has(Unit $unit): bool
    {
        return isset($this->byCode[$unit->code]);
    }

    public function find(Unit $unit): ?UnitDefinition
    {
        return $this->byCode[$unit->code] ?? null;
    }

    public function get(Unit $unit): UnitDefinition
    {
        return $this->find($unit) ?? throw UnknownUnit::forUnit($unit);
    }

    /** @return list<UnitDefinition> */
    public function all(): array
    {
        return array_values($this->byCode);
    }

    /** @return list<UnitDefinition> */
    public function inCategory(UnitCategory $category): array
    {
        return array_values(array_filter(
            $this->byCode,
            static fn (UnitDefinition $d): bool => $d->category === $category,
        ));
    }
}
