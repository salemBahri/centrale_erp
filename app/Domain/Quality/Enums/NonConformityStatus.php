<?php

declare(strict_types=1);

namespace App\Domain\Quality\Enums;

enum NonConformityStatus: string
{
    case Open = 'open';
    case Investigating = 'investigating';
    case Resolved = 'resolved';
    case Closed = 'closed';

    /** A non-conformity blocks its OF until it is Closed. */
    public function isOpen(): bool
    {
        return $this !== self::Closed;
    }
}
