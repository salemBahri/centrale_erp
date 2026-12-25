<?php

namespace Tests\Feature\Audit;

use App\Actions\Core\RecordAuditEntry;
use App\Domain\Core\Audit\AuditEvent;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordAuditEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_who_what_when_and_the_old_and_new_values(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor);

        $log = app(RecordAuditEntry::class)->handle(
            AuditEvent::STOCK_CORRECTED,
            null,
            ['physical' => '40.0000'],
            ['physical' => '38.0000'],
            '  stocktake difference  ',
        );

        $this->assertSame($actor->id, $log->user_id);
        $this->assertSame('stock.corrected', $log->event);
        $this->assertSame(['physical' => '40.0000'], $log->old_values);
        $this->assertSame(['physical' => '38.0000'], $log->new_values);
        $this->assertSame('stocktake difference', $log->reason);
        $this->assertNotNull($log->created_at);
    }

    public function test_it_stores_the_record_it_is_about(): void
    {
        $user = User::factory()->create();

        $log = app(RecordAuditEntry::class)->handle(AuditEvent::SETTING_CHANGED, $user, ['a' => '1'], ['a' => '2']);

        $this->assertSame($user->getMorphClass(), $log->auditable_type);
        $this->assertSame($user->id, $log->auditable_id);
        $this->assertTrue($log->auditable->is($user));
    }

    public function test_events_with_a_business_reason_are_refused_without_one(): void
    {
        foreach ([null, '', '   '] as $blank) {
            try {
                app(RecordAuditEntry::class)->handle(AuditEvent::STOCK_CORRECTED, null, [], [], $blank);
                $this->fail('Expected a reason to be required.');
            } catch (ReasonRequired $e) {
                $this->assertSame('REASON_REQUIRED', $e->errorCode());
            }
        }

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_other_events_need_no_reason(): void
    {
        $log = app(RecordAuditEntry::class)->handle(AuditEvent::SETTING_CHANGED, null, ['k' => '1'], ['k' => '2']);

        $this->assertNull($log->reason);
    }

    public function test_hidden_and_ignored_attributes_never_reach_the_table(): void
    {
        $log = app(RecordAuditEntry::class)->handle(
            AuditEvent::UPDATED,
            null,
            ['password' => 'old-secret', 'name' => 'A', 'updated_at' => 'x'],
            ['password' => 'new-secret', 'name' => 'B', 'remember_token' => 'y'],
        );

        $this->assertSame(['password' => '[hidden]', 'name' => 'A'], $log->old_values);
        $this->assertSame(['password' => '[hidden]', 'name' => 'B'], $log->new_values);
    }

    public function test_the_actor_can_be_given_and_system_actions_have_none(): void
    {
        $user = User::factory()->create();

        $given = app(RecordAuditEntry::class)->handle(AuditEvent::CREATED, null, [], [], null, $user->id);
        $system = app(RecordAuditEntry::class)->handle(AuditEvent::CREATED);

        $this->assertSame($user->id, $given->user_id);
        $this->assertNull($system->user_id);
        $this->assertNull($system->ip_address);
    }
}
