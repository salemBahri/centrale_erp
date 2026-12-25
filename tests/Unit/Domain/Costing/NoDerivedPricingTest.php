<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Costing;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Selling price and margin are typed in by a person (CONFIRMED). The costing
 * namespace may inform, but it must never offer a way to derive them.
 */
final class NoDerivedPricingTest extends TestCase
{
    private const FORBIDDEN = '/price|margin|markup|profit|suggest/i';

    public function test_no_costing_class_exposes_price_or_margin(): void
    {
        $files = glob(dirname(__DIR__, 4) . '/app/Domain/Costing/*.php');

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $reflection = new ReflectionClass('App\\Domain\\Costing\\' . basename($file, '.php'));

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                $this->assertDoesNotMatchRegularExpression(self::FORBIDDEN, $method->getName(), $reflection->getName() . '::' . $method->getName());
            }

            foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
                $this->assertDoesNotMatchRegularExpression(self::FORBIDDEN, $property->getName(), $reflection->getName() . '::$' . $property->getName());
            }
        }
    }
}
