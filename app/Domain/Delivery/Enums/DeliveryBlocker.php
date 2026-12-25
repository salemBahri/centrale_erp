<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Enums;

enum DeliveryBlocker: string
{
    case OrderNotDeliverable = 'order_not_deliverable';
    case NoManufacturingOrders = 'no_manufacturing_orders';
    case OfNotClosed = 'of_not_closed';
    case PackagingCheckMissing = 'packaging_check_missing';
    case OpenNonConformity = 'open_non_conformity';
}
