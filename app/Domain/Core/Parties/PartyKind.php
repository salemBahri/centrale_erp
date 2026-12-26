<?php

declare(strict_types=1);

namespace App\Domain\Core\Parties;

/** A firm or a private person. */
enum PartyKind: string
{
    case Company = 'company';
    case Individual = 'individual';
    case Architect = 'architect';
    case Shop = 'shop';
}
