<?php

declare(strict_types=1);

namespace App\Domain\Shared\StateMachine;

use DateTimeImmutable;
use UnitEnum;

final readonly class HistoryEntry
{
    public function __construct(
        public UnitEnum $from,
        public UnitEnum $to,
        public DateTimeImmutable $at,
        public ?string $actorId,
        public ?string $reason,
    ) {}

    /** @return array<string, string|null> */
    public function toArray(): array
    {
        return [
            'from' => EnumValue::of($this->from),
            'to' => EnumValue::of($this->to),
            'at' => $this->at->format(DATE_ATOM),
            'actor_id' => $this->actorId,
            'reason' => $this->reason,
        ];
    }
}
