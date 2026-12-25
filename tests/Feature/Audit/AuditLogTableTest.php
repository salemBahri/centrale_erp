<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class AuditLogTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_table_has_the_expected_columns_and_no_update_timestamp(): void
    {
        $this->assertTrue(Schema::hasColumns('audit_logs', [
            'id', 'user_id', 'event', 'auditable_type', 'auditable_id',
            'old_values', 'new_values', 'reason', 'ip_address', 'created_at',
        ]));
        $this->assertFalse(Schema::hasColumn('audit_logs', 'updated_at'));
    }

    public function test_it_is_indexed_for_lookup_by_record_and_by_event(): void
    {
        $columns = array_map(fn (array $index) => $index['columns'], Schema::getIndexes('audit_logs'));

        $this->assertContains(['auditable_type', 'auditable_id'], $columns);
        $this->assertContains(['event'], $columns);
        $this->assertContains(['created_at'], $columns);
    }

    public function test_json_values_round_trip_with_arabic_text(): void
    {
        $log = AuditLog::create([
            'event' => 'updated',
            'old_values' => ['name' => 'سالم', 'nested' => ['a' => 1]],
            'new_values' => ['name' => 'Salem'],
        ])->fresh();

        $this->assertSame(['name' => 'سالم', 'nested' => ['a' => 1]], $log->old_values);
        $this->assertSame(['name' => 'Salem'], $log->new_values);
        $this->assertNotNull($log->created_at);
    }

    public function test_an_entry_cannot_be_updated(): void
    {
        $log = AuditLog::create(['event' => 'created']);

        $this->expectException(LogicException::class);

        $log->update(['reason' => 'rewritten history']);
    }

    public function test_an_entry_cannot_be_deleted(): void
    {
        $log = AuditLog::create(['event' => 'created']);

        $this->expectException(LogicException::class);

        $log->delete();
    }

    public function test_a_user_who_acted_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        AuditLog::create(['user_id' => $user->id, 'event' => 'created']);

        $this->expectException(QueryException::class);

        DB::table('users')->where('id', $user->id)->delete();
    }

    public function test_entries_can_be_found_by_their_subject(): void
    {
        $one = User::factory()->create();
        $two = User::factory()->create();

        AuditLog::create(['event' => 'updated', 'auditable_type' => $one->getMorphClass(), 'auditable_id' => $one->id]);

        $this->assertSame(1, AuditLog::forSubject($one)->where('event', 'updated')->count());
        $this->assertSame(0, AuditLog::forSubject($two)->where('event', 'updated')->count());
    }
}
