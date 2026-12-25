<?php

declare(strict_types=1);

namespace App\Domain\Shared\Quantity;

use App\Domain\Shared\Exceptions\InvalidUnit;

final readonly class Unit
{
    public string $code;

    public function __construct(string $code)
    {
        $normalized = strtolower(trim($code));

        if (preg_match('/^[a-z0-9._-]{1,16}$/', $normalized) !== 1) {
            throw InvalidUnit::forCode($code);
        }

        $this->code = $normalized;
    }

    public function equals(self $other): bool
    {
        return $this->code === $other->code;
    }
}
