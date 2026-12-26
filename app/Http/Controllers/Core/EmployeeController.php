<?php

namespace App\Http\Controllers\Core;

use App\Actions\Core\CreateEmployee;
use App\Actions\Core\EmployeeDetails;
use App\Actions\Core\UpdateEmployee;
use App\Domain\Shared\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\StoreEmployeeRequest;
use App\Http\Requests\Core\UpdateEmployeeRequest;
use App\Models\Core\Department;
use App\Models\Core\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::EMPLOYEES_VIEW);

        $manage = Gate::allows(Permission::EMPLOYEES_MANAGE);
        $departmentId = $request->integer('department');

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'department' => $departmentId > 0 && Department::whereKey($departmentId)->exists() ? (string) $departmentId : '',
            'show_inactive' => $request->boolean('show_inactive'),
        ];

        $employees = Employee::query()
            ->with(['department', 'user'])
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $like = '%' . addcslashes($filters['search'], '%_\\') . '%';
                $query->where(fn ($q) => $q->where('code', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('job_title', 'like', $like));
            })
            ->when($filters['department'] !== '', fn ($query) => $query->where('department_id', (int) $filters['department']))
            ->when(!$filters['show_inactive'], fn ($query) => $query->where('is_active', true))
            ->orderBy('code')
            ->get()
            ->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'code' => $employee->code,
                'name' => $employee->name,
                'department' => $employee->department->displayName(),
                'phone' => $employee->phone,
                'job_title' => $employee->job_title,
                'has_account' => $employee->user_id !== null,
                // The sign-in address is shown only to those who manage employees.
                'account' => $manage ? $employee->user?->email : null,
                'is_active' => $employee->is_active,
            ])
            ->all();

        return Inertia::render('Workshop/Employees/Index', [
            'employees' => $employees,
            'filters' => $filters,
            'departments' => $this->departments(false),
            'can' => ['manage' => $manage],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize(Permission::EMPLOYEES_MANAGE);

        return Inertia::render('Workshop/Employees/Create', [
            'departments' => $this->departments(true),
            'users' => $this->users(null),
        ]);
    }

    public function store(StoreEmployeeRequest $request, CreateEmployee $createEmployee): RedirectResponse
    {
        $employee = $createEmployee->handle($request->user(), $this->details($request->validated()));

        return redirect()
            ->route('workshop.employees.index')
            ->with('success', __('Employee :code created.', ['code' => $employee->code]));
    }

    public function edit(Employee $employee): Response
    {
        Gate::authorize(Permission::EMPLOYEES_MANAGE);

        return Inertia::render('Workshop/Employees/Edit', [
            'employee' => [
                'id' => $employee->id,
                'code' => $employee->code,
                'name' => $employee->name,
                'department_id' => $employee->department_id,
                'user_id' => $employee->user_id,
                'phone' => $employee->phone ?? '',
                'job_title' => $employee->job_title ?? '',
                'is_active' => $employee->is_active,
            ],
            'departments' => $this->departments(true, $employee->department_id),
            'users' => $this->users($employee->id),
        ]);
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee, UpdateEmployee $updateEmployee): RedirectResponse
    {
        $updateEmployee->handle($request->user(), $employee, $this->details($request->validated()));

        return redirect()
            ->route('workshop.employees.index')
            ->with('success', __('Employee :code saved.', ['code' => $employee->code]));
    }

    /** @param array<string, mixed> $data */
    private function details(array $data): EmployeeDetails
    {
        return new EmployeeDetails(
            name: $data['name'],
            departmentId: (int) $data['department_id'],
            userId: isset($data['user_id']) ? (int) $data['user_id'] : null,
            phone: $data['phone'] ?? null,
            jobTitle: $data['job_title'] ?? null,
            isActive: isset($data['is_active']) ? filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) : true,
        );
    }

    /** @return list<array{id: int, code: string, name: string}> */
    private function departments(bool $activeOnly, ?int $alsoId = null): array
    {
        return Department::query()
            ->when($activeOnly, fn ($query) => $query->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $alsoId)))
            ->orderBy('code')
            ->get()
            ->map(fn (Department $department): array => [
                'id' => $department->id,
                'code' => $department->code,
                'name' => $department->displayName(),
            ])
            ->all();
    }

    /** The accounts not yet linked to an employee (and the one of this employee). @return list<array{id: int, name: string, email: string}> */
    private function users(?int $employeeId): array
    {
        $taken = Employee::query()
            ->whereNotNull('user_id')
            ->when($employeeId, fn ($query) => $query->where('id', '!=', $employeeId))
            ->pluck('user_id');

        return User::query()
            ->whereNotIn('id', $taken)
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email])
            ->all();
    }
}
