<?php

declare(strict_types=1);

namespace App\Domain\Settings\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class SettingChanged implements DomainEvent
{
    public function __construct(
        public string $key,
        public ?string $oldValue,
        public ?string $newValue,
        public string $actorId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
