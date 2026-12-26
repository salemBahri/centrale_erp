<?php

declare(strict_types=1);

namespace App\Domain\Core\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class InvalidParty extends DomainRuleException
{
    public const CODE = 'INVALID_PARTY';

    /** A field that is missing, too long or badly written. */
    public static function field(string $field, string $reason): self
    {
        return new self(self::CODE, "The field '{$field}' is not valid ({$reason}).", ['field' => $field, 'reason' => $reason]);
    }

    public static function badPrefix(string $prefix): self
    {
        return new self(
            self::CODE,
            "The code prefix '{$prefix}' must be 1 to 6 capital letters or digits.",
            ['field' => 'prefix', 'reason' => 'bad_prefix', 'prefix' => $prefix],
        );
    }

    public static function badCodeWidth(int $width): self
    {
        return new self(self::CODE, "The code number width {$width} is out of range.", ['field' => 'width', 'reason' => 'bad_width', 'width' => $width]);
    }

    public static function badSequence(int $sequence): self
    {
        return new self(self::CODE, "The sequence number {$sequence} is not valid.", ['field' => 'sequence', 'reason' => 'bad_sequence', 'sequence' => $sequence]);
    }
}
