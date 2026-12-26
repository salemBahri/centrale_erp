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

class DepartmentScreenTest extends TestCase
{
    use RefreshDatabase;

    private const MANAGERS = [RoleMatrix::ADMINISTRATION, RoleMatrix::PRODUCTION_MANAGER];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->userWithRole(RoleMatrix::ADMINISTRATION);
        $this->seed(DepartmentsSeeder::class);
    }

    private function payload(array $override = []): array
    {
        return array_merge(['code' => 'paint', 'names' => ['ar' => ' دهان ', 'fr' => 'Peinture', 'en' => '']], $override);
    }

    private function codes(array $query): array
    {
        $response = $this->actingAs($this->admin)->get(route('workshop.departments.index', $query));

        return collect(Assert::fromTestResponse($response)->toArray()['props']['departments'])->pluck('code')->all();
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('workshop.departments.index'))->assertRedirect(route('login'));
    }

    public function test_every_role_can_look_but_only_the_managers_can_change(): void
    {
        foreach (RoleMatrix::roles() as $role) {
            $user = $this->userWithRole($role);
            $manages = in_array($role, self::MANAGERS, true);

            $this->actingAs($user)->get(route('workshop.departments.index'))->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('Workshop/Departments/Index')->where('can.manage', $manages));

            $create = $this->actingAs($user)->get(route('workshop.departments.create'));
            $store = $this->actingAs($user)->postJson(route('workshop.departments.store'), $this->payload(['code' => 'P' . strlen($role)]));

            if ($manages) {
                $create->assertOk();
                $store->assertRedirect();
            } else {
                $create->assertForbidden();
                $store->assertForbidden();
            }
        }
    }

    public function test_the_four_starting_departments_are_listed_by_code(): void
    {
        $this->actingAs($this->admin)->get(route('workshop.departments.index'))->assertInertia(fn (Assert $page) => $page
            ->has('departments', 4)
            ->where('departments.0.code', 'CUTTING')
            ->where('departments.3.code', 'WOOD'));
    }

    public function test_a_department_is_added_with_a_clean_code_and_names_and_audited(): void
    {
        $this->actingAs($this->admin)->postJson(route('workshop.departments.store'), $this->payload())
            ->assertRedirect(route('workshop.departments.index'))
            ->assertSessionHas('success', __('Department :code created.', ['code' => 'PAINT']));

        $department = Department::where('code', 'PAINT')->sole();

        $this->assertSame(['ar' => 'دهان', 'fr' => 'Peinture'], $department->names);
        $this->assertTrue($department->is_active);

        $log = AuditLog::forSubject($department)->where('event', 'created')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('PAINT', $log->new_values['code']);
    }

    public function test_bad_entries_are_refused_field_by_field(): void
    {
        foreach ([
            ['code', ['code' => '']],
            ['code', ['code' => 'A']],
            ['code', ['code' => 'ABCDEFGHIJK']],
            ['code', ['code' => 'AB-1']],
            ['code', ['code' => 'wood']],
            ['names', ['names' => []]],
            ['names', ['names' => ['ar' => '', 'fr' => '  ', 'en' => '']]],
            ['names.fr', ['names' => ['fr' => str_repeat('x', 101)]]],
        ] as [$field, $override]) {
            $this->actingAs($this->admin)->postJson(route('workshop.departments.store'), $this->payload($override))
                ->assertJsonValidationErrors($field);
        }

        $this->assertSame(4, Department::count());
    }

    public function test_it_saves_the_changes_and_never_the_code(): void
    {
        $department = Department::where('code', 'WOOD')->sole();

        $this->actingAs($this->admin)->putJson(route('workshop.departments.update', $department), [
            'code' => 'HACK',
            'names' => ['en' => 'Carpentry'],
            'is_active' => true,
        ])->assertRedirect(route('workshop.departments.index'))
            ->assertSessionHas('success', __('Department :code saved.', ['code' => 'WOOD']));

        $this->assertSame('WOOD', $department->fresh()->code);
        $this->assertSame(['en' => 'Carpentry'], $department->fresh()->names);
    }

    public function test_a_department_is_deactivated_never_deleted_and_the_audit_shows_only_what_changed(): void
    {
        $department = Department::where('code', 'SEWING')->sole();

        $this->actingAs($this->admin)->putJson(route('workshop.departments.update', $department), ['names' => $department->names, 'is_active' => false])
            ->assertRedirect();

        $this->assertFalse($department->fresh()->is_active);

        $log = AuditLog::forSubject($department)->where('event', 'updated')->sole();
        $this->assertSame(['is_active'], array_keys($log->new_values));

        $this->actingAs($this->admin)->deleteJson('/workshop/departments/' . $department->id)->assertStatus(405);
        $this->assertSame(4, Department::count());
    }

    public function test_a_department_with_active_work_centers_cannot_be_deactivated(): void
    {
        $department = Department::where('code', 'WOOD')->sole();
        WorkCenter::factory()->create(['department_id' => $department->id]);

        $this->actingAs($this->admin)->putJson(route('workshop.departments.update', $department), ['names' => $department->names, 'is_active' => false])
            ->assertJsonValidationErrors('is_active');

        $this->assertTrue($department->fresh()->is_active);
    }

    public function test_those_who_may_not_manage_cannot_change_a_department(): void
    {
        $department = Department::where('code', 'WOOD')->sole();

        $this->putJson(route('workshop.departments.update', $department), ['names' => ['en' => 'X'], 'is_active' => true])->assertUnauthorized();
        $this->actingAs($this->userWithRole(RoleMatrix::WORKSHOP_SUPERVISOR))
            ->putJson(route('workshop.departments.update', $department), ['names' => ['en' => 'X'], 'is_active' => true])->assertForbidden();

        $this->assertSame('Woodworking', $department->fresh()->names['en']);
    }

    public function test_inactive_departments_are_hidden_unless_asked_for(): void
    {
        Department::factory()->inactive()->create(['code' => 'OLD1']);

        $this->assertNotContains('OLD1', $this->codes([]));
        $this->assertContains('OLD1', $this->codes(['show_inactive' => 1]));
    }

    public function test_the_search_finds_a_code_or_a_name_in_any_language(): void
    {
        $this->assertSame(['WOOD'], $this->codes(['search' => 'woodwork']));
        $this->assertSame(['SEWING'], $this->codes(['search' => 'خياطة']));
        $this->assertSame(['UPHOLSTERY'], $this->codes(['search' => 'upho']));
        $this->assertSame(['CUTTING'], $this->codes(['search' => 'COUPE']));
        $this->assertSame([], $this->codes(['search' => 'nothing like this']));
    }
}
