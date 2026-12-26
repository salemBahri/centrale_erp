<?php

namespace App\Http\Controllers\Inventory;

use App\Actions\Inventory\CreateWarehouse;
use App\Actions\Inventory\SetDefaultReceivingWarehouse;
use App\Actions\Inventory\UpdateWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Permission;
use App\Domain\Shared\SettingKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreWarehouseRequest;
use App\Http\Requests\Inventory\UpdateWarehouseRequest;
use App\Models\Inventory\Warehouse;
use App\Support\Http\DomainErrorMessage;
use App\Support\Settings\DatabaseSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WarehouseController extends Controller
{
    public function index(Request $request, DatabaseSettings $settings): Response
    {
        Gate::authorize(Permission::WAREHOUSES_VIEW);

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'kind' => WarehouseKind::tryFrom((string) $request->query('kind', ''))?->value ?? '',
            'show_inactive' => $request->boolean('show_inactive'),
        ];

        $default = $settings->getString(SettingKey::DEFAULT_RECEIVING_WAREHOUSE);

        $warehouses = Warehouse::query()
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $like = '%' . addcslashes($filters['search'], '%_\\') . '%';
                $query->where(fn ($q) => $q->where('code', 'like', $like)->orWhere('name', 'like', $like));
            })
            ->when($filters['kind'] !== '', fn ($query) => $query->where('kind', $filters['kind']))
            ->when(!$filters['show_inactive'], fn ($query) => $query->where('is_active', true))
            ->orderBy('code')
            ->get()
            ->map(fn (Warehouse $warehouse): array => [
                'id' => $warehouse->id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
                'kind' => $warehouse->kind->value,
                'is_active' => $warehouse->is_active,
                'is_default' => $warehouse->code === $default,
            ])
            ->all();

        return Inertia::render('Inventory/Warehouses/Index', [
            'warehouses' => $warehouses,
            'filters' => $filters,
            'kinds' => $this->kinds(),
            'can' => ['manage' => Gate::allows(Permission::WAREHOUSES_MANAGE)],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize(Permission::WAREHOUSES_MANAGE);

        return Inertia::render('Inventory/Warehouses/Create', ['kinds' => $this->kinds()]);
    }

    public function store(StoreWarehouseRequest $request, CreateWarehouse $createWarehouse): RedirectResponse
    {
        $data = $request->validated();

        try {
            $warehouse = $createWarehouse->handle($request->user(), $data['code'], $data['name'], WarehouseKind::from($data['kind']));
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return redirect()
            ->route('inventory.warehouses.index')
            ->with('success', __('Warehouse :code created.', ['code' => $warehouse->code]));
    }

    public function edit(Warehouse $warehouse, DatabaseSettings $settings): Response
    {
        Gate::authorize(Permission::WAREHOUSES_MANAGE);

        return Inertia::render('Inventory/Warehouses/Edit', [
            'warehouse' => [
                'id' => $warehouse->id,
                'code' => $warehouse->code,
                'name' => $warehouse->name,
                'kind' => $warehouse->kind->value,
                'is_active' => $warehouse->is_active,
                'is_default' => $warehouse->code === $settings->getString(SettingKey::DEFAULT_RECEIVING_WAREHOUSE),
                'can_be_default' => $warehouse->is_active && $warehouse->kind === WarehouseKind::Company,
            ],
        ]);
    }

    public function update(UpdateWarehouseRequest $request, Warehouse $warehouse, UpdateWarehouse $updateWarehouse): RedirectResponse
    {
        $data = $request->validated();

        try {
            $updateWarehouse->handle(
                $request->user(),
                $warehouse,
                $data['name'],
                filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
            );
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return redirect()
            ->route('inventory.warehouses.index')
            ->with('success', __('Warehouse :code saved.', ['code' => $warehouse->code]));
    }

    public function setDefault(Request $request, Warehouse $warehouse, SetDefaultReceivingWarehouse $setDefault): RedirectResponse
    {
        try {
            $setDefault->handle($request->user(), $warehouse);
        } catch (DomainRuleException $e) {
            return back()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return back()->with('success', __('Warehouse :code is now the default receiving warehouse.', ['code' => $warehouse->code]));
    }

    /** @return list<string> */
    private function kinds(): array
    {
        return array_map(static fn (WarehouseKind $kind): string => $kind->value, WarehouseKind::cases());
    }
}
