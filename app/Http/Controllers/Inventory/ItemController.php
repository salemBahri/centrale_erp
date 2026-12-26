<?php

namespace App\Http\Controllers\Inventory;

use App\Actions\Inventory\CreateItem;
use App\Actions\Inventory\ItemDetails;
use App\Actions\Inventory\UpdateItem;
use App\Domain\Costing\CostVisibility;
use App\Domain\Inventory\Items\ItemType;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreItemRequest;
use App\Http\Requests\Inventory\UpdateItemRequest;
use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;
use App\Support\Access\EffectivePermissions;
use App\Support\Http\DomainErrorMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ItemController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): Response
    {
        Gate::authorize(Permission::ITEMS_VIEW);

        $canViewCosts = $this->canViewCosts($request);

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'type' => ItemType::tryFrom((string) $request->query('type', ''))?->value ?? '',
            'show_inactive' => $request->boolean('show_inactive'),
        ];

        $items = Item::query()
            ->with('unit')
            ->when($filters['search'] !== '', fn ($query) => $this->search($query, $filters['search']))
            ->when($filters['type'] !== '', fn ($query) => $query->where('type', $filters['type']))
            ->when(!$filters['show_inactive'], fn ($query) => $query->where('is_active', true))
            ->orderBy('code')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Item $item): array => $this->row($item, $canViewCosts));

        return Inertia::render('Inventory/Items/Index', [
            'items' => $items,
            'filters' => $filters,
            'types' => $this->types(),
            'can' => [
                'manage' => Gate::allows(Permission::ITEMS_MANAGE),
                'view_costs' => $canViewCosts,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize(Permission::ITEMS_MANAGE);

        return Inertia::render('Inventory/Items/Create', [
            'types' => $this->types(),
            'units' => $this->unitOptions(),
            'canViewCosts' => $this->canViewCosts($request),
        ]);
    }

    public function store(StoreItemRequest $request, CreateItem $createItem): RedirectResponse
    {
        $data = $request->validated();

        try {
            $item = $createItem->handle(
                $request->user(),
                ItemType::from($data['type']),
                $data['unit'],
                $this->details($data, $this->canViewCosts($request) ? ($data['standard_cost'] ?? null) : null),
            );
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return redirect()
            ->route('inventory.items.index')
            ->with('success', __('Item :code created.', ['code' => $item->code]));
    }

    public function edit(Request $request, Item $item): Response
    {
        Gate::authorize(Permission::ITEMS_MANAGE);

        $canViewCosts = $this->canViewCosts($request);

        $payload = [
            'id' => $item->id,
            'code' => $item->code,
            'type' => $item->type->value,
            'unit' => $item->unit->symbol,
            'names' => array_merge(['ar' => '', 'fr' => '', 'en' => ''], $item->names),
            'can_be_purchased' => $item->can_be_purchased,
            'can_be_sold' => $item->can_be_sold,
            'tracks_stock' => $item->tracks_stock,
            'sale_price' => $item->sale_price,
            'is_active' => $item->is_active,
        ];

        if ($canViewCosts) {
            $payload['standard_cost'] = $item->standard_cost;
        }

        return Inertia::render('Inventory/Items/Edit', [
            'item' => $payload,
            'canViewCosts' => $canViewCosts,
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item, UpdateItem $updateItem): RedirectResponse
    {
        $data = $request->validated();

        // A person who may not see costs never changes the cost: it stays as it is.
        $cost = $this->canViewCosts($request) ? ($data['standard_cost'] ?? null) : $item->standard_cost;

        try {
            $updateItem->handle($request->user(), $item, $this->details($data, $cost));
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return redirect()
            ->route('inventory.items.index')
            ->with('success', __('Item :code saved.', ['code' => $item->code]));
    }

    private function canViewCosts(Request $request): bool
    {
        return CostVisibility::canView(EffectivePermissions::for($request->user()));
    }

    /** @param array<string, mixed> $data */
    private function details(array $data, ?string $standardCost): ItemDetails
    {
        $names = (array) ($data['names'] ?? []);

        return new ItemDetails(
            names: ['ar' => $names['ar'] ?? null, 'fr' => $names['fr'] ?? null, 'en' => $names['en'] ?? null],
            canBePurchased: filter_var($data['can_be_purchased'], FILTER_VALIDATE_BOOLEAN),
            canBeSold: filter_var($data['can_be_sold'], FILTER_VALIDATE_BOOLEAN),
            tracksStock: filter_var($data['tracks_stock'], FILTER_VALIDATE_BOOLEAN),
            salePrice: $data['sale_price'] ?? null,
            standardCost: $standardCost,
            isActive: filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
        );
    }

    /** Matches the code or a name in any language, ignoring capitals. */
    private function search($query, string $term): void
    {
        $like = '%' . addcslashes(mb_strtolower($term), '%_\\') . '%';

        $query->where(function ($q) use ($like) {
            $q->whereRaw('LOWER(code) LIKE ?', [$like]);

            foreach (['ar', 'fr', 'en'] as $locale) {
                $q->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(names, '\$.{$locale}'))) LIKE ?", [$like]);
            }
        });
    }

    /** @return array<string, mixed> */
    private function row(Item $item, bool $canViewCosts): array
    {
        $row = [
            'id' => $item->id,
            'code' => $item->code,
            'name' => $item->displayName(),
            'type' => $item->type->value,
            'unit' => $item->unit->symbol,
            'can_be_purchased' => $item->can_be_purchased,
            'can_be_sold' => $item->can_be_sold,
            'tracks_stock' => $item->tracks_stock,
            'sale_price' => $item->sale_price,
            'is_active' => $item->is_active,
        ];

        if ($canViewCosts) {
            $row['standard_cost'] = $item->standard_cost;
        }

        return $row;
    }

    /** @return list<string> */
    private function types(): array
    {
        return array_map(static fn (ItemType $type): string => $type->value, ItemType::cases());
    }

    /** @return list<array{value: string, label: string}> */
    private function unitOptions(): array
    {
        $locale = app()->getLocale();

        return UnitOfMeasure::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(static fn (UnitOfMeasure $unit): array => [
                'value' => $unit->code,
                'label' => $unit->symbol . ' - ' . ($unit->names[$locale] ?? $unit->names['en'] ?? $unit->code),
            ])
            ->all();
    }
}
