<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Enums;

enum BomVersionStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Archived = 'archived';

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    public function isUsableForPlanning(): bool
    {
        return $this === self::Approved;
    }
}
