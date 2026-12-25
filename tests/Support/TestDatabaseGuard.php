<?php

namespace Tests\Support;

use RuntimeException;

/**
 * Feature tests wipe their database (RefreshDatabase). This guard makes it
 * impossible to run them on anything but a database dedicated to tests.
 */
final class TestDatabaseGuard
{
    public static function assertSafe(string $driver, string $database): void
    {
        if ($driver === 'sqlite' && $database === ':memory:') {
            return;
        }

        if (str_ends_with($database, '_test')) {
            return;
        }

        throw new RuntimeException(
            "Refusing to run tests on database '{$database}': its name must end with '_test'. Check .env.testing."
        );
    }
}
