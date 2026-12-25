<?php

declare(strict_types=1);

namespace App\Domain\Receivables\Events;

use App\Domain\Shared\Events\DomainEvent;
use App\Domain\Shared\Money\Money;
use DateTimeImmutable;

final readonly class PaymentRecorded implements DomainEvent
{
    public function __construct(
        public int $paymentId,
        public Money $amount,
        public DateTimeImmutable $occurredAt,
    ) {}
}
