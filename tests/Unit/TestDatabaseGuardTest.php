<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\TestDatabaseGuard;

final class TestDatabaseGuardTest extends TestCase
{
    public function test_a_database_named_for_tests_is_accepted(): void
    {
        TestDatabaseGuard::assertSafe('mysql', 'rabt_erp_test');

        $this->addToAssertionCount(1);
    }

    public function test_an_in_memory_sqlite_database_is_accepted(): void
    {
        TestDatabaseGuard::assertSafe('sqlite', ':memory:');

        $this->addToAssertionCount(1);
    }

    public function test_the_development_database_is_refused(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("'rabt_erp'");

        TestDatabaseGuard::assertSafe('mysql', 'rabt_erp');
    }

    public function test_other_names_and_files_are_refused(): void
    {
        foreach ([['mysql', ''], ['mysql', 'test_rabt'], ['mysql', 'rabt_erp_testing'], ['sqlite', 'database/database.sqlite']] as [$driver, $database]) {
            try {
                TestDatabaseGuard::assertSafe($driver, $database);
                $this->fail("Expected '{$database}' to be refused.");
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
