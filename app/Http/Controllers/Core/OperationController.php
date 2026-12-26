<?php

namespace App\Http\Controllers\Core;

use App\Actions\Core\CreateOperation;
use App\Actions\Core\UpdateOperation;
use App\Domain\Shared\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\StoreOperationRequest;
use App\Http\Requests\Core\UpdateOperationRequest;
use App\Models\Core\Department;
use App\Models\Core\Operation;
use App\Models\Core\WorkCenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OperationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::WORKSHOP_VIEW);

        $departmentId = $request->integer('department');

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'department' => $departmentId > 0 && Department::whereKey($departmentId)->exists() ? (string) $departmentId : '',
            'show_inactive' => $request->boolean('show_inactive'),
        ];

        $operations = Operation::query()
            ->with(['department', 'defaultWorkCenter'])
            ->when($filters['search'] !== '', fn ($query) => $query->search($filters['search']))
            ->when($filters['department'] !== '', fn ($query) => $query->where('department_id', (int) $filters['department']))
            ->when(!$filters['show_inactive'], fn ($query) => $query->where('is_active', true))
            ->orderBy('code')
            ->get()
            ->map(fn (Operation $operation): array => [
                'id' => $operation->id,
                'code' => $operation->code,
                'name' => $operation->displayName(),
                'department' => $operation->department->displayName(),
                'default_work_center' => $operation->defaultWorkCenter
                    ? $operation->defaultWorkCenter->code . ' - ' . $operation->defaultWorkCenter->displayName()
                    : null,
                'is_active' => $operation->is_active,
            ])
            ->all();

        return Inertia::render('Workshop/Operations/Index', [
            'operations' => $operations,
            'filters' => $filters,
            'departments' => $this->departments(false),
            'can' => ['manage' => Gate::allows(Permission::WORKSHOP_MANAGE)],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize(Permission::WORKSHOP_MANAGE);

        return Inertia::render('Workshop/Operations/Create', [
            'departments' => $this->departments(true),
            'workCenters' => $this->workCenters(null),
        ]);
    }

    public function store(StoreOperationRequest $request, CreateOperation $createOperation): RedirectResponse
    {
        $data = $request->validated();

        $operation = $createOperation->handle(
            $request->user(),
            $data['code'],
            $data['names'],
            (int) $data['department_id'],
            isset($data['default_work_center_id']) ? (int) $data['default_work_center_id'] : null,
        );

        return redirect()
            ->route('workshop.operations.index')
            ->with('success', __('Operation :code created.', ['code' => $operation->code]));
    }

    public function edit(Operation $operation): Response
    {
        Gate::authorize(Permission::WORKSHOP_MANAGE);

        return Inertia::render('Workshop/Operations/Edit', [
            'operation' => [
                'id' => $operation->id,
                'code' => $operation->code,
                'names' => array_merge(['ar' => '', 'fr' => '', 'en' => ''], $operation->names),
                'department_id' => $operation->department_id,
                'default_work_center_id' => $operation->default_work_center_id,
                'is_active' => $operation->is_active,
            ],
            'departments' => $this->departments(true, $operation->department_id),
            'workCenters' => $this->workCenters($operation->default_work_center_id),
        ]);
    }

    public function update(UpdateOperationRequest $request, Operation $operation, UpdateOperation $updateOperation): RedirectResponse
    {
        $data = $request->validated();

        $updateOperation->handle(
            $request->user(),
            $operation,
            $data['names'],
            (int) $data['department_id'],
            isset($data['default_work_center_id']) ? (int) $data['default_work_center_id'] : null,
            filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
        );

        return redirect()
            ->route('workshop.operations.index')
            ->with('success', __('Operation :code saved.', ['code' => $operation->code]));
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

    /** The active work centers (and the one already chosen). @return list<array{id: int, code: string, name: string, department_id: int}> */
    private function workCenters(?int $alsoId): array
    {
        return WorkCenter::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $alsoId))
            ->orderBy('code')
            ->get()
            ->map(fn (WorkCenter $workCenter): array => [
                'id' => $workCenter->id,
                'code' => $workCenter->code,
                'name' => $workCenter->displayName(),
                'department_id' => $workCenter->department_id,
            ])
            ->all();
    }
}
