<?php

declare(strict_types=1);

namespace App\Domain\Core\Parties;

/** How a customer came to us. */
enum SalesChannel: string
{
    case Website = 'website';
    case Facebook = 'facebook';
    case Whatsapp = 'whatsapp';
    case Phone = 'phone';
}
