<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

final class InvalidDocumentNumber extends DomainRuleException
{
    public const CODE = 'INVALID_DOCUMENT_NUMBER';

    public static function forValue(string $value): self
    {
        return new self(self::CODE, "'{$value}' is not a valid document number.", ['value' => $value]);
    }

    public static function forParts(int $year, int $sequence): self
    {
        return new self(
            self::CODE,
            "Invalid document number parts: year {$year}, sequence {$sequence}.",
            ['year' => $year, 'sequence' => $sequence],
        );
    }
}
