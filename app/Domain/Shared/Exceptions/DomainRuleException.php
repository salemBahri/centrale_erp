<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use RuntimeException;
use Throwable;

abstract class DomainRuleException extends RuntimeException
{
    /** @param array<string, scalar|null> $context */
    final public function __construct(
        private readonly string $errorCode,
        string $message,
        private readonly array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    /** @return array<string, scalar|null> */
    public function context(): array
    {
        return $this->context;
    }
}
