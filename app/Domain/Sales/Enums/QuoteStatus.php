<?php

declare(strict_types=1);

namespace App\Domain\Sales\Enums;

enum QuoteStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Accepted, self::Rejected, self::Expired => true,
            default => false,
        };
    }
}
