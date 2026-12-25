<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Support;

use App\Domain\Shared\Ports\SettingsReader;

final class InMemorySettings implements SettingsReader
{
    /** @param array<string, string> $values */
    public function __construct(private array $values = [])
    {
    }

    public function getString(string $key): ?string
    {
        return $this->values[$key] ?? null;
    }
}
