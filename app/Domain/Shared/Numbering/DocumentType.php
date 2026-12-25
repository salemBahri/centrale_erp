<?php

declare(strict_types=1);

namespace App\Domain\Shared\Numbering;

/**
 * Prefixes are PROPOSED (THREE section 9). The customer invoice format and
 * whether sequences are yearly or continuous are OPEN (O8): this enum and
 * DocumentNumber define the text format only, never the sequence rule.
 */
enum DocumentType: string
{
    case Quote = 'DV';
    case SalesOrder = 'BC';
    case ManufacturingOrder = 'OF';
    case DeliveryNote = 'BL';
    case CustomerInvoice = 'FA';
    case NonConformity = 'NC';
    case PurchaseRequest = 'DA';
    case PurchaseOrder = 'BA';
    case GoodsReceipt = 'RC';
    case Payment = 'PAY';

    public function sequenceWidth(): int
    {
        return match ($this) {
            self::NonConformity => 4,
            default => 5,
        };
    }
}
