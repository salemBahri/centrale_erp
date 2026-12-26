<?php

namespace Tests\Feature\Core;

use App\Models\AuditLog;
use App\Models\Core\Department;
use App\Models\Core\Operation;
use App\Models\Core\WorkCenter;
use App\Models\User;
use App\Support\Access\RoleMatrix;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OperationScreenTest extends TestCase
{
    use RefreshDatabase;

    private const MANAGERS = [RoleMatrix::ADMINISTRATION, RoleMatrix::PRODUCTION_MANAGER];

    private User $admin;
    private Department $wood;
    private Department $sewing;
    private WorkCenter $saw;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->userWithRole(RoleMatrix::ADMINISTRATION);
        $this->seed(DepartmentsSeeder::class);
        $this->wood = Department::where('code', 'WOOD')->sole();
        $this->sewing = Department::where('code', 'SEWING')->sole();
        $this->saw = WorkCenter::factory()->create(['code' => 'SAW1', 'department_id' => $this->wood->id]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'code' => 'cut1',
            'names' => ['fr' => ' Découpe ', 'en' => 'Cutting'],
            'department_id' => $this->wood->id,
            'default_work_center_id' => $this->saw->id,
        ], $override);
    }

    private function codes(array $query): array
    {
        $response = $this->actingAs($this->admin)->get(route('workshop.operations.index', $query));

        return collect(Assert::fromTestResponse($response)->toArray()['props']['operations'])->pluck('code')->all();
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('workshop.operations.index'))->assertRedirect(route('login'));
    }

    public function test_every_role_can_look_but_only_the_managers_can_change(): void
    {
        foreach (RoleMatrix::roles() as $role) {
            $user = $this->userWithRole($role);
            $manages = in_array($role, self::MANAGERS, true);

            $this->actingAs($user)->get(route('workshop.operations.index'))->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('can.manage', $manages));

            $store = $this->actingAs($user)->postJson(route('workshop.operations.store'), $this->payload(['code' => 'O' . strlen($role)]));
            $manages ? $store->assertRedirect() : $store->assertForbidden();
        }
    }

    public function test_an_operation_is_added_with_its_department_and_default_work_center_and_audited(): void
    {
        $this->actingAs($this->admin)->postJson(route('workshop.operations.store'), $this->payload())
            ->assertRedirect(route('workshop.operations.index'))
            ->assertSessionHas('success', __('Operation :code created.', ['code' => 'CUT1']));

        $operation = Operation::where('code', 'CUT1')->sole();

        $this->assertSame(['fr' => 'Découpe', 'en' => 'Cutting'], array_merge(['fr' => null], $operation->names));
        $this->assertSame($this->saw->id, $operation->default_work_center_id);
        $this->assertSame('CUT1', AuditLog::forSubject($operation)->where('event', 'created')->sole()->new_values['code']);
    }

    public function test_the_default_work_center_is_optional(): void
    {
        $this->actingAs($this->admin)->postJson(route('workshop.operations.store'), $this->payload(['default_work_center_id' => null]))->assertRedirect();

        $this->assertNull(Operation::where('code', 'CUT1')->sole()->default_work_center_id);
    }

    public function test_bad_entries_are_refused_field_by_field(): void
    {
        foreach ([
            ['code', ['code' => '']],
            ['code', ['code' => 'A']],
            ['code', ['code' => 'AB-1']],
            ['names', ['names' => []]],
            ['department_id', ['department_id' => '']],
            ['department_id', ['department_id' => 999999]],
            ['default_work_center_id', ['default_work_center_id' => 999999]],
        ] as [$field, $override]) {
            $this->actingAs($this->admin)->postJson(route('workshop.operations.store'), $this->payload($override))
                ->assertJsonValidationErrors($field);
        }

        $this->assertSame(0, Operation::count());
    }

    public function test_the_default_work_center_must_belong_to_the_department_and_be_active(): void
    {
        $this->actingAs($this->admin)->postJson(route('workshop.operations.store'), $this->payload(['department_id' => $this->sewing->id]))
            ->assertJsonValidationErrors('default_work_center_id');

        $this->saw->update(['is_active' => false]);
        $this->actingAs($this->admin)->postJson(route('workshop.operations.store'), $this->payload())
            ->assertJsonValidationErrors('default_work_center_id');

        $this->assertSame(0, Operation::count());
    }

    public function test_an_inactive_department_is_refused(): void
    {
        $this->sewing->update(['is_active' => false]);

        $this->actingAs($this->admin)->postJson(route('workshop.operations.store'), $this->payload(['department_id' => $this->sewing->id, 'default_work_center_id' => null]))
            ->assertJsonValidationErrors('department_id');
    }

    public function test_it_saves_the_changes_and_never_the_code(): void
    {
        $operation = Operation::factory()->create(['code' => 'CUT1', 'department_id' => $this->wood->id, 'names' => ['en' => 'Cutting']]);

        $this->actingAs($this->admin)->putJson(route('workshop.operations.update', $operation), [
            'code' => 'HACK',
            'names' => ['en' => 'Cutting wood'],
            'department_id' => $this->wood->id,
            'default_work_center_id' => $this->saw->id,
            'is_active' => true,
        ])->assertRedirect(route('workshop.operations.index'))
            ->assertSessionHas('success', __('Operation :code saved.', ['code' => 'CUT1']));

        $operation->refresh();

        $this->assertSame('CUT1', $operation->code);
        $this->assertSame(['en' => 'Cutting wood'], $operation->names);
        $this->assertSame($this->saw->id, $operation->default_work_center_id);
    }

    public function test_an_operation_is_deactivated_never_deleted_and_the_audit_shows_only_what_changed(): void
    {
        $operation = Operation::factory()->create(['department_id' => $this->wood->id, 'default_work_center_id' => $this->saw->id]);

        $this->actingAs($this->admin)->putJson(route('workshop.operations.update', $operation), [
            'names' => $operation->names,
            'department_id' => $this->wood->id,
            'default_work_center_id' => $this->saw->id,
            'is_active' => false,
        ])->assertRedirect();

        $this->assertFalse($operation->fresh()->is_active);
        $this->assertSame(['is_active'], array_keys(AuditLog::forSubject($operation)->where('event', 'updated')->sole()->new_values));

        $this->actingAs($this->admin)->deleteJson('/workshop/operations/' . $operation->id)->assertStatus(405);
        $this->assertSame(1, Operation::count());
    }

    public function test_an_operation_keeps_a_work_center_that_was_switched_off_after_it_was_chosen(): void
    {
        $operation = Operation::factory()->create(['department_id' => $this->wood->id, 'default_work_center_id' => $this->saw->id]);
        $this->saw->update(['is_active' => false]);

        $this->actingAs($this->admin)->putJson(route('workshop.operations.update', $operation), [
            'names' => ['en' => 'Renamed'],
            'department_id' => $this->wood->id,
            'default_work_center_id' => $this->saw->id,
            'is_active' => true,
        ])->assertRedirect();

        $this->assertSame($this->saw->id, $operation->fresh()->default_work_center_id);
    }

    public function test_those_who_may_not_manage_cannot_change_an_operation(): void
    {
        $operation = Operation::factory()->create(['department_id' => $this->wood->id, 'names' => ['en' => 'Cutting']]);
        $body = ['names' => ['en' => 'X'], 'department_id' => $this->wood->id, 'is_active' => true];

        $this->putJson(route('workshop.operations.update', $operation), $body)->assertUnauthorized();
        $this->actingAs($this->userWithRole(RoleMatrix::WORKSHOP_SUPERVISOR))
            ->putJson(route('workshop.operations.update', $operation), $body)->assertForbidden();

        $this->assertSame(['en' => 'Cutting'], $operation->fresh()->names);
    }

    public function test_the_list_filters_by_search_department_and_status(): void
    {
        Operation::factory()->create(['code' => 'CUT1', 'department_id' => $this->wood->id, 'names' => ['en' => 'Cutting']]);
        Operation::factory()->create(['code' => 'STI1', 'department_id' => $this->sewing->id, 'names' => ['en' => 'Stitching']]);
        Operation::factory()->inactive()->create(['code' => 'OLD1', 'department_id' => $this->wood->id]);

        $this->assertSame(['CUT1', 'STI1'], $this->codes([]));
        $this->assertSame(['CUT1', 'OLD1', 'STI1'], $this->codes(['show_inactive' => 1]));
        $this->assertSame(['STI1'], $this->codes(['search' => 'STITCH']));
        $this->assertSame(['CUT1'], $this->codes(['department' => $this->wood->id]));
        $this->assertSame(['CUT1', 'STI1'], $this->codes(['department' => 999999]));
    }
}
