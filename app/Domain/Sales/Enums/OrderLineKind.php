<?php

declare(strict_types=1);

namespace App\Domain\Sales\Enums;

/**
 * Manufactured: gets one OF. CustomerFabric: a line that represents the
 * customer's own fabric, never an OF. Service and Purchased (resale): the
 * OF decision is OPEN (O18).
 */
enum OrderLineKind: string
{
    case Manufactured = 'manufactured';
    case CustomerFabric = 'customer_fabric';
    case Service = 'service';
    case Purchased = 'purchased';
}
