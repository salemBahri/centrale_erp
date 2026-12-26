<?php

namespace Tests\Feature\Core;

use App\Models\AuditLog;
use App\Models\Core\Department;
use App\Models\Core\Employee;
use App\Models\User;
use App\Support\Access\RoleMatrix;
use Database\Seeders\DepartmentsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmployeeScreenTest extends TestCase
{
    use RefreshDatabase;

    private const VIEWERS = [RoleMatrix::ADMINISTRATION, RoleMatrix::PRODUCTION_MANAGER];
    private const MANAGERS = [RoleMatrix::ADMINISTRATION];

    private User $admin;
    private Department $wood;
    private Department $sewing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->userWithRole(RoleMatrix::ADMINISTRATION);
        $this->seed(SettingsSeeder::class);
        $this->seed(DepartmentsSeeder::class);
        $this->wood = Department::where('code', 'WOOD')->sole();
        $this->sewing = Department::where('code', 'SEWING')->sole();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => ' Karim Ben Ali ',
            'department_id' => $this->wood->id,
            'phone' => ' 20123456 ',
            'job_title' => 'Carpenter',
        ], $override);
    }

    private function rows(array $query = [], ?User $as = null): array
    {
        $response = $this->actingAs($as ?? $this->admin)->get(route('workshop.employees.index', $query));

        return Assert::fromTestResponse($response)->toArray()['props']['employees'];
    }

    private function codes(array $query): array
    {
        return collect($this->rows($query))->pluck('code')->all();
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('workshop.employees.index'))->assertRedirect(route('login'));
    }

    public function test_only_some_roles_look_and_only_the_administrator_changes(): void
    {
        foreach (RoleMatrix::roles() as $role) {
            $user = $this->userWithRole($role);

            $look = $this->actingAs($user)->get(route('workshop.employees.index'));
            in_array($role, self::VIEWERS, true)
                ? $look->assertOk()->assertInertia(fn (Assert $page) => $page->where('can.manage', in_array($role, self::MANAGERS, true)))
                : $look->assertForbidden();

            $create = $this->actingAs($user)->get(route('workshop.employees.create'));
            $store = $this->actingAs($user)->postJson(route('workshop.employees.store'), $this->payload());

            if (in_array($role, self::MANAGERS, true)) {
                $create->assertOk();
                $store->assertRedirect();
            } else {
                $create->assertForbidden();
                $store->assertForbidden();
            }
        }
    }

    public function test_employees_get_codes_in_sequence_and_a_refused_entry_uses_no_number(): void
    {
        $this->actingAs($this->admin)->postJson(route('workshop.employees.store'), $this->payload(['name' => '']))
            ->assertJsonValidationErrors('name');
        $this->actingAs($this->admin)->postJson(route('workshop.employees.store'), $this->payload(['department_id' => 999999]))
            ->assertJsonValidationErrors('department_id');

        $this->actingAs($this->admin)->postJson(route('workshop.employees.store'), $this->payload())
            ->assertRedirect(route('workshop.employees.index'))
            ->assertSessionHas('success', __('Employee :code created.', ['code' => 'EMP-00001']));
        $this->actingAs($this->admin)->postJson(route('workshop.employees.store'), $this->payload(['name' => 'Salma']));

        $this->assertSame(['EMP-00001', 'EMP-00002'], Employee::orderBy('id')->pluck('code')->all());
    }

    public function test_the_entry_is_cleaned_and_the_creation_audited(): void
    {
        $this->actingAs($this->admin)->postJson(route('workshop.employees.store'), $this->payload(['job_title' => '  ']));

        $employee = Employee::sole();

        $this->assertSame('Karim Ben Ali', $employee->name);
        $this->assertSame('20123456', $employee->phone);
        $this->assertNull($employee->job_title);
        $this->assertTrue($employee->is_active);

        $log = AuditLog::forSubject($employee)->where('event', 'created')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('EMP-00001', $log->new_values['code']);
    }

    public function test_bad_entries_are_refused_field_by_field(): void
    {
        foreach ([
            ['name', ['name' => '']],
            ['name', ['name' => str_repeat('x', 151)]],
            ['department_id', ['department_id' => '']],
            ['department_id', ['department_id' => 999999]],
            ['user_id', ['user_id' => 999999]],
            ['phone', ['phone' => str_repeat('1', 31)]],
            ['job_title', ['job_title' => str_repeat('x', 101)]],
        ] as [$field, $override]) {
            $this->actingAs($this->admin)->postJson(route('workshop.employees.store'), $this->payload($override))
                ->assertJsonValidationErrors($field);
        }

        $this->assertSame(0, Employee::count());
    }

    public function test_an_inactive_department_is_refused(): void
    {
        $this->sewing->update(['is_active' => false]);

        $this->actingAs($this->admin)->postJson(route('workshop.employees.store'), $this->payload(['department_id' => $this->sewing->id]))
            ->assertJsonValidationErrors('department_id');

        $this->assertSame(0, Employee::count());
    }

    public function test_an_account_can_belong_to_one_employee_only(): void
    {
        $account = User::factory()->create();

        $this->actingAs($this->admin)->postJson(route('workshop.employees.store'), $this->payload(['user_id' => $account->id]))->assertRedirect();
        $this->actingAs($this->admin)->postJson(route('workshop.employees.store'), $this->payload(['user_id' => $account->id]))
            ->assertJsonValidationErrors('user_id');

        $other = Employee::factory()->create(['department_id' => $this->wood->id]);
        $this->actingAs($this->admin)->putJson(route('workshop.employees.update', $other), $this->payload(['user_id' => $account->id, 'is_active' => true]))
            ->assertJsonValidationErrors('user_id');

        $first = Employee::where('user_id', $account->id)->sole();
        $this->actingAs($this->admin)->putJson(route('workshop.employees.update', $first), $this->payload(['user_id' => $account->id, 'is_active' => true]))
            ->assertRedirect();
    }

    public function test_the_forms_offer_only_the_accounts_that_are_free(): void
    {
        $taken = User::factory()->create();
        $free = User::factory()->create();
        $employee = Employee::factory()->create(['department_id' => $this->wood->id, 'user_id' => $taken->id]);

        $this->actingAs($this->admin)->get(route('workshop.employees.create'))
            ->assertInertia(fn (Assert $page) => $page->where('users', fn ($users) => collect($users)->pluck('id')->contains($free->id)
                && !collect($users)->pluck('id')->contains($taken->id)));

        $this->actingAs($this->admin)->get(route('workshop.employees.edit', $employee))
            ->assertInertia(fn (Assert $page) => $page->where('users', fn ($users) => collect($users)->pluck('id')->contains($taken->id)));
    }

    public function test_it_saves_the_changes_and_never_the_code(): void
    {
        $employee = Employee::factory()->create(['code' => 'EMP-00001', 'department_id' => $this->wood->id, 'name' => 'Old name']);

        $this->actingAs($this->admin)->putJson(route('workshop.employees.update', $employee), $this->payload([
            'code' => 'HACK',
            'name' => 'New name',
            'department_id' => $this->sewing->id,
            'is_active' => true,
        ]))->assertRedirect(route('workshop.employees.index'))
            ->assertSessionHas('success', __('Employee :code saved.', ['code' => 'EMP-00001']));

        $employee->refresh();

        $this->assertSame('EMP-00001', $employee->code);
        $this->assertSame('New name', $employee->name);
        $this->assertSame($this->sewing->id, $employee->department_id);
    }

    public function test_a_person_is_deactivated_never_deleted_and_the_audit_shows_only_what_changed(): void
    {
        $employee = Employee::factory()->create(['department_id' => $this->wood->id, 'name' => 'Karim Ben Ali', 'phone' => '20123456', 'job_title' => 'Carpenter']);

        $this->actingAs($this->admin)->putJson(route('workshop.employees.update', $employee), $this->payload(['is_active' => false]))->assertRedirect();

        $this->assertFalse($employee->fresh()->is_active);
        $this->assertSame(['is_active'], array_keys(AuditLog::forSubject($employee)->where('event', 'updated')->sole()->new_values));

        $this->actingAs($this->admin)->deleteJson('/workshop/employees/' . $employee->id)->assertStatus(405);
        $this->assertSame(1, Employee::count());
    }

    public function test_those_who_may_not_manage_cannot_change_an_employee(): void
    {
        $employee = Employee::factory()->create(['department_id' => $this->wood->id, 'name' => 'Karim']);
        $body = $this->payload(['name' => 'Changed', 'is_active' => true]);

        $this->putJson(route('workshop.employees.update', $employee), $body)->assertUnauthorized();
        $this->actingAs($this->userWithRole(RoleMatrix::PRODUCTION_MANAGER))
            ->putJson(route('workshop.employees.update', $employee), $body)->assertForbidden();

        $this->assertSame('Karim', $employee->fresh()->name);
    }

    public function test_the_sign_in_address_is_shown_only_to_the_administrator(): void
    {
        $account = User::factory()->create(['email' => 'karim@example.com']);
        Employee::factory()->create(['department_id' => $this->wood->id, 'user_id' => $account->id]);

        $asAdmin = $this->rows();
        $asManager = $this->rows([], $this->userWithRole(RoleMatrix::PRODUCTION_MANAGER));

        $this->assertSame('karim@example.com', $asAdmin[0]['account']);
        $this->assertNull($asManager[0]['account']);
        $this->assertTrue($asManager[0]['has_account']);
    }

    public function test_the_list_filters_by_search_department_and_status(): void
    {
        Employee::factory()->create(['code' => 'EMP-00001', 'name' => 'Karim Ben Ali', 'phone' => '20123456', 'job_title' => 'Carpenter', 'department_id' => $this->wood->id]);
        Employee::factory()->create(['code' => 'EMP-00002', 'name' => 'Salma Trabelsi', 'phone' => '55111222', 'job_title' => 'Seamstress', 'department_id' => $this->sewing->id]);
        Employee::factory()->inactive()->create(['code' => 'EMP-00003', 'name' => 'Old Timer', 'department_id' => $this->wood->id]);

        $this->assertSame(['EMP-00001', 'EMP-00002'], $this->codes([]));
        $this->assertSame(['EMP-00001', 'EMP-00002', 'EMP-00003'], $this->codes(['show_inactive' => 1]));
        $this->assertSame(['EMP-00001'], $this->codes(['search' => 'KARIM']));
        $this->assertSame(['EMP-00002'], $this->codes(['search' => '5511']));
        $this->assertSame(['EMP-00002'], $this->codes(['search' => 'seamstress']));
        $this->assertSame(['EMP-00002'], $this->codes(['search' => 'emp-00002']));
        $this->assertSame(['EMP-00002'], $this->codes(['department' => $this->sewing->id]));
        $this->assertSame([], $this->codes(['search' => 'nobody']));
    }
}
