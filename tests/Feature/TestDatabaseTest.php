<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TestDatabaseTest extends TestCase
{
    public function test_feature_tests_run_on_the_dedicated_test_database(): void
    {
        $this->assertStringEndsWith('_test', DB::connection()->getDatabaseName());
    }

    public function test_the_test_database_uses_utf8mb4(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('This check needs MySQL.');
        }

        $row = DB::selectOne(
            'select default_character_set_name as charset, default_collation_name as collation from information_schema.schemata where schema_name = ?',
            [DB::connection()->getDatabaseName()],
        );

        $this->assertSame('utf8mb4', $row->charset);
        $this->assertStringStartsWith('utf8mb4_', $row->collation);
    }
}
