<?php

declare(strict_types=1);

namespace App\Domain\Shared\Events;

/**
 * Marker for plain domain events. Events are immutable facts named in the
 * past tense; each carries its own occurredAt. Whether a listener runs
 * inside the transaction or on a queue is decided by the application.
 */
interface DomainEvent
{
}
