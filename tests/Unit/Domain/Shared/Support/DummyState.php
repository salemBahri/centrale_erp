<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared\Support;

enum DummyState: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Done = 'done';
    case Cancelled = 'cancelled';
}
