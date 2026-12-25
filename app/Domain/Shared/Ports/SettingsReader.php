<?php

declare(strict_types=1);

namespace App\Domain\Shared\Ports;

/**
 * The only port of the domain layer. Rules read configurable values
 * (thresholds, policies) through it; defaults live in the settings seed,
 * never in the rules. Returns null when the key does not exist.
 */
interface SettingsReader
{
    public function getString(string $key): ?string;
}
