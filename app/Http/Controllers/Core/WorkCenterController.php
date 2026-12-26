<?php

namespace App\Http\Controllers\Core;

use App\Actions\Core\CreateWorkCenter;
use App\Actions\Core\UpdateWorkCenter;
use App\Domain\Shared\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\StoreWorkCenterRequest;
use App\Http\Requests\Core\UpdateWorkCenterRequest;
use App\Models\Core\Department;
use App\Models\Core\WorkCenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkCenterController extends Controller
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

        $workCenters = WorkCenter::query()
            ->with('department')
            ->when($filters['search'] !== '', fn ($query) => $query->search($filters['search']))
            ->when($filters['department'] !== '', fn ($query) => $query->where('department_id', (int) $filters['department']))
            ->when(!$filters['show_inactive'], fn ($query) => $query->where('is_active', true))
            ->orderBy('code')
            ->get()
            ->map(fn (WorkCenter $workCenter): array => [
                'id' => $workCenter->id,
                'code' => $workCenter->code,
                'name' => $workCenter->displayName(),
                'department_id' => $workCenter->department_id,
                'department' => $workCenter->department->displayName(),
                'is_active' => $workCenter->is_active,
            ])
            ->all();

        return Inertia::render('Workshop/WorkCenters/Index', [
            'workCenters' => $workCenters,
            'filters' => $filters,
            'departments' => $this->departments(false),
            'can' => ['manage' => Gate::allows(Permission::WORKSHOP_MANAGE)],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize(Permission::WORKSHOP_MANAGE);

        return Inertia::render('Workshop/WorkCenters/Create', ['departments' => $this->departments(true)]);
    }

    public function store(StoreWorkCenterRequest $request, CreateWorkCenter $createWorkCenter): RedirectResponse
    {
        $data = $request->validated();

        $workCenter = $createWorkCenter->handle($request->user(), $data['code'], (int) $data['department_id'], $data['names']);

        return redirect()
            ->route('workshop.work-centers.index')
            ->with('success', __('Work center :code created.', ['code' => $workCenter->code]));
    }

    public function edit(WorkCenter $workCenter): Response
    {
        Gate::authorize(Permission::WORKSHOP_MANAGE);

        return Inertia::render('Workshop/WorkCenters/Edit', [
            'workCenter' => [
                'id' => $workCenter->id,
                'code' => $workCenter->code,
                'department_id' => $workCenter->department_id,
                'names' => array_merge(['ar' => '', 'fr' => '', 'en' => ''], $workCenter->names),
                'is_active' => $workCenter->is_active,
            ],
            'departments' => $this->departments(true, $workCenter->department_id),
        ]);
    }

    public function update(UpdateWorkCenterRequest $request, WorkCenter $workCenter, UpdateWorkCenter $updateWorkCenter): RedirectResponse
    {
        $data = $request->validated();

        $updateWorkCenter->handle(
            $request->user(),
            $workCenter,
            (int) $data['department_id'],
            $data['names'],
            filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
        );

        return redirect()
            ->route('workshop.work-centers.index')
            ->with('success', __('Work center :code saved.', ['code' => $workCenter->code]));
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
}
