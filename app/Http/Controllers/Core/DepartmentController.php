<?php

namespace App\Http\Controllers\Core;

use App\Actions\Core\CreateDepartment;
use App\Actions\Core\UpdateDepartment;
use App\Domain\Shared\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\StoreDepartmentRequest;
use App\Http\Requests\Core\UpdateDepartmentRequest;
use App\Models\Core\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::WORKSHOP_VIEW);

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'show_inactive' => $request->boolean('show_inactive'),
        ];

        $departments = Department::query()
            ->withCount(['workCenters as active_work_centers_count' => fn ($query) => $query->where('is_active', true)])
            ->when($filters['search'] !== '', fn ($query) => $query->search($filters['search']))
            ->when(!$filters['show_inactive'], fn ($query) => $query->where('is_active', true))
            ->orderBy('code')
            ->get()
            ->map(fn (Department $department): array => [
                'id' => $department->id,
                'code' => $department->code,
                'name' => $department->displayName(),
                'is_active' => $department->is_active,
                'active_work_centers' => $department->active_work_centers_count,
            ])
            ->all();

        return Inertia::render('Workshop/Departments/Index', [
            'departments' => $departments,
            'filters' => $filters,
            'can' => ['manage' => Gate::allows(Permission::WORKSHOP_MANAGE)],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize(Permission::WORKSHOP_MANAGE);

        return Inertia::render('Workshop/Departments/Create');
    }

    public function store(StoreDepartmentRequest $request, CreateDepartment $createDepartment): RedirectResponse
    {
        $data = $request->validated();

        $department = $createDepartment->handle($request->user(), $data['code'], $data['names']);

        return redirect()
            ->route('workshop.departments.index')
            ->with('success', __('Department :code created.', ['code' => $department->code]));
    }

    public function edit(Department $department): Response
    {
        Gate::authorize(Permission::WORKSHOP_MANAGE);

        return Inertia::render('Workshop/Departments/Edit', [
            'department' => [
                'id' => $department->id,
                'code' => $department->code,
                'names' => array_merge(['ar' => '', 'fr' => '', 'en' => ''], $department->names),
                'is_active' => $department->is_active,
                'active_work_centers' => $department->workCenters()->where('is_active', true)->count(),
            ],
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department, UpdateDepartment $updateDepartment): RedirectResponse
    {
        $data = $request->validated();

        $updateDepartment->handle(
            $request->user(),
            $department,
            $data['names'],
            filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
        );

        return redirect()
            ->route('workshop.departments.index')
            ->with('success', __('Department :code saved.', ['code' => $department->code]));
    }
}
