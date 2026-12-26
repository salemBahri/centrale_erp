<?php

declare(strict_types=1);

namespace App\Domain\Core\Parties;

/** What an address of a customer is used for. */
enum AddressKind: string
{
    case Billing = 'billing';
    case Delivery = 'delivery';
}
