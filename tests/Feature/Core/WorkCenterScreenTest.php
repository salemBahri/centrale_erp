<?php

namespace Tests\Feature\Core;

use App\Models\AuditLog;
use App\Models\Core\Department;
use App\Models\Core\WorkCenter;
use App\Models\User;
use App\Support\Access\RoleMatrix;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkCenterScreenTest extends TestCase
{
    use RefreshDatabase;

    private const MANAGERS = [RoleMatrix::ADMINISTRATION, RoleMatrix::PRODUCTION_MANAGER];

    private User $admin;
    private Department $wood;
    private Department $sewing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->userWithRole(RoleMatrix::ADMINISTRATION);
        $this->seed(DepartmentsSeeder::class);
        $this->wood = Department::where('code', 'WOOD')->sole();
        $this->sewing = Department::where('code', 'SEWING')->sole();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'code' => 'saw1',
            'department_id' => $this->wood->id,
            'names' => ['fr' => ' Scie ', 'en' => 'Saw'],
        ], $override);
    }

    private function codes(array $query): array
    {
        $response = $this->actingAs($this->admin)->get(route('workshop.work-centers.index', $query));

        return collect(Assert::fromTestResponse($response)->toArray()['props']['workCenters'])->pluck('code')->all();
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('workshop.work-centers.index'))->assertRedirect(route('login'));
    }

    public function test_every_role_can_look_but_only_the_managers_can_change(): void
    {
        foreach (RoleMatrix::roles() as $role) {
            $user = $this->userWithRole($role);
            $manages = in_array($role, self::MANAGERS, true);

            $this->actingAs($user)->get(route('workshop.work-centers.index'))->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('Workshop/WorkCenters/Index')->where('can.manage', $manages));

            $store = $this->actingAs($user)->postJson(route('workshop.work-centers.store'), $this->payload(['code' => 'W' . strlen($role)]));

            $manages ? $store->assertRedirect() : $store->assertForbidden();
            $manages
                ? $this->actingAs($user)->get(route('workshop.work-centers.create'))->assertOk()
                : $this->actingAs($user)->get(route('workshop.work-centers.create'))->assertForbidden();
        }
    }

    public function test_a_work_center_is_added_with_its_department_and_audited(): void
    {
        $this->actingAs($this->admin)->postJson(route('workshop.work-centers.store'), $this->payload())
            ->assertRedirect(route('workshop.work-centers.index'))
            ->assertSessionHas('success', __('Work center :code created.', ['code' => 'SAW1']));

        $workCenter = WorkCenter::where('code', 'SAW1')->sole();

        $this->assertSame($this->wood->id, $workCenter->department_id);
        $this->assertEquals(['fr' => 'Scie', 'en' => 'Saw'], $workCenter->names);

        $this->assertSame('SAW1', AuditLog::forSubject($workCenter)->where('event', 'created')->sole()->new_values['code']);
    }

    public function test_bad_entries_are_refused_field_by_field(): void
    {
        WorkCenter::factory()->create(['code' => 'SAW1', 'department_id' => $this->wood->id]);

        foreach ([
            ['code', ['code' => '']],
            ['code', ['code' => 'AB-1']],
            ['code', ['code' => 'saw1']],
            ['department_id', ['department_id' => '']],
            ['department_id', ['department_id' => 999999]],
            ['names', ['names' => []]],
        ] as [$field, $override]) {
            $this->actingAs($this->admin)->postJson(route('workshop.work-centers.store'), $this->payload($override))
                ->assertJsonValidationErrors($field);
        }

        $this->assertSame(1, WorkCenter::count());
    }

    public function test_a_work_center_cannot_be_added_to_an_inactive_department(): void
    {
        $this->sewing->update(['is_active' => false]);

        $this->actingAs($this->admin)->postJson(route('workshop.work-centers.store'), $this->payload(['department_id' => $this->sewing->id]))
            ->assertJsonValidationErrors('department_id');

        $this->assertSame(0, WorkCenter::count());
    }

    public function test_it_moves_to_another_department_and_never_changes_its_code(): void
    {
        $workCenter = WorkCenter::factory()->create(['code' => 'SAW1', 'department_id' => $this->wood->id, 'names' => ['en' => 'Saw']]);

        $this->actingAs($this->admin)->putJson(route('workshop.work-centers.update', $workCenter), [
            'code' => 'HACK',
            'department_id' => $this->sewing->id,
            'names' => ['en' => 'Saw'],
            'is_active' => true,
        ])->assertRedirect(route('workshop.work-centers.index'))
            ->assertSessionHas('success', __('Work center :code saved.', ['code' => 'SAW1']));

        $this->assertSame('SAW1', $workCenter->fresh()->code);
        $this->assertSame($this->sewing->id, $workCenter->fresh()->department_id);
    }

    public function test_a_work_center_is_deactivated_never_deleted(): void
    {
        $workCenter = WorkCenter::factory()->create(['department_id' => $this->wood->id]);

        $this->actingAs($this->admin)->putJson(route('workshop.work-centers.update', $workCenter), [
            'department_id' => $this->wood->id,
            'names' => $workCenter->names,
            'is_active' => false,
        ])->assertRedirect();

        $this->assertFalse($workCenter->fresh()->is_active);

        $log = AuditLog::forSubject($workCenter)->where('event', 'updated')->sole();
        $this->assertSame(['is_active'], array_keys($log->new_values));

        $this->actingAs($this->admin)->deleteJson('/workshop/work-centers/' . $workCenter->id)->assertStatus(405);
        $this->assertSame(1, WorkCenter::count());
    }

    public function test_those_who_may_not_manage_cannot_change_a_work_center(): void
    {
        $workCenter = WorkCenter::factory()->create(['department_id' => $this->wood->id, 'names' => ['en' => 'Saw']]);
        $body = ['department_id' => $this->wood->id, 'names' => ['en' => 'X'], 'is_active' => true];

        $this->putJson(route('workshop.work-centers.update', $workCenter), $body)->assertUnauthorized();
        $this->actingAs($this->userWithRole(RoleMatrix::WORKSHOP_SUPERVISOR))
            ->putJson(route('workshop.work-centers.update', $workCenter), $body)->assertForbidden();

        $this->assertSame(['en' => 'Saw'], $workCenter->fresh()->names);
    }

    public function test_the_list_filters_by_department_status_and_search(): void
    {
        WorkCenter::factory()->create(['code' => 'SAW1', 'department_id' => $this->wood->id, 'names' => ['en' => 'Saw table']]);
        WorkCenter::factory()->create(['code' => 'MACH1', 'department_id' => $this->sewing->id, 'names' => ['en' => 'Sewing machine']]);
        WorkCenter::factory()->inactive()->create(['code' => 'OLD1', 'department_id' => $this->wood->id]);

        $this->assertEqualsCanonicalizing(['SAW1', 'MACH1'], $this->codes([]));
        $this->assertEqualsCanonicalizing(['SAW1', 'MACH1', 'OLD1'], $this->codes(['show_inactive' => 1]));
        $this->assertSame(['SAW1'], $this->codes(['department' => $this->wood->id]));
        $this->assertSame(['MACH1'], $this->codes(['search' => 'MACHINE']));
        $this->assertSame(['SAW1'], $this->codes(['search' => 'saw1']));
        $this->assertEqualsCanonicalizing(['SAW1', 'MACH1'], $this->codes(['department' => 999999]));
    }
}
