<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Items;

/** What kind of thing an item is. One table holds them all; this is only a choice. */
enum ItemType: string
{
    case RawMaterial = 'raw_material';
    case Fabric = 'fabric';
    case Foam = 'foam';
    case Accessory = 'accessory';
    case Packaging = 'packaging';
    case SemiFinished = 'semi_finished';
    case FinishedProduct = 'finished_product';
    case Service = 'service';

    /** The prefix the code of this type starts with, until the settings say otherwise. */
    public function defaultPrefix(): string
    {
        return match ($this) {
            self::RawMaterial => 'MAT',
            self::Fabric => 'FAB',
            self::Foam => 'FOM',
            self::Accessory => 'ACC',
            self::Packaging => 'PKG',
            self::SemiFinished => 'SFG',
            self::FinishedProduct => 'FIN',
            self::Service => 'SRV',
        };
    }
}
