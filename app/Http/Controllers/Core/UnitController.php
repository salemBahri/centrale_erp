<?php

namespace App\Http\Controllers\Core;

use App\Actions\Core\CreateUnit;
use App\Actions\Core\UnitChanges;
use App\Actions\Core\UnitDetails;
use App\Actions\Core\UpdateUnit;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\UnitCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\StoreUnitRequest;
use App\Http\Requests\Core\UpdateUnitRequest;
use App\Models\Core\UnitOfMeasure;
use App\Support\Http\DomainErrorMessage;
use App\Support\Units\UnitUsage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    public function index(Request $request, UnitUsage $usage): Response
    {
        Gate::authorize(Permission::UNITS_VIEW);

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'category' => UnitCategory::tryFrom((string) $request->query('category', ''))?->value ?? '',
            'show_inactive' => $request->boolean('show_inactive'),
        ];

        $units = UnitOfMeasure::query()
            ->when($filters['search'] !== '', fn ($query) => $this->search($query, $filters['search']))
            ->when($filters['category'] !== '', fn ($query) => $query->where('category', $filters['category']))
            ->when(!$filters['show_inactive'], fn ($query) => $query->where('is_active', true))
            ->orderBy('category')
            ->orderByDesc('base_category')
            ->orderBy('id')
            ->get()
            ->map(fn (UnitOfMeasure $unit): array => [
                'id' => $unit->id,
                'code' => $unit->code,
                'symbol' => $unit->symbol,
                'name' => $unit->displayName(),
                'category' => $unit->category,
                'factor_to_base' => $this->plain($unit->factor_to_base),
                'is_base' => $unit->isBase(),
                'is_active' => $unit->is_active,
                'used_by' => $usage->total($unit),
            ])
            ->all();

        return Inertia::render('Inventory/Units/Index', [
            'units' => $units,
            'filters' => $filters,
            'categories' => $this->categoryOptions(),
            'can' => ['manage' => Gate::allows(Permission::UNITS_MANAGE)],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize(Permission::UNITS_MANAGE);

        return Inertia::render('Inventory/Units/Create', [
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(StoreUnitRequest $request, CreateUnit $createUnit): RedirectResponse
    {
        $data = $request->validated();

        try {
            $unit = $createUnit->handle($request->user(), new UnitDetails(
                code: $data['code'],
                category: $data['category'],
                factorToBase: $data['factor_to_base'],
                names: $this->names($data),
                symbol: $data['symbol'],
                decimals: (int) ($data['decimals'] ?? 3),
            ));
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return redirect()
            ->route('inventory.units.index')
            ->with('success', __('Unit :code created.', ['code' => $unit->code]));
    }

    public function edit(UnitOfMeasure $unit, UnitUsage $usage): Response
    {
        Gate::authorize(Permission::UNITS_MANAGE);

        $usedBy = $usage->total($unit);

        return Inertia::render('Inventory/Units/Edit', [
            'unit' => [
                'id' => $unit->id,
                'code' => $unit->code,
                'category' => $unit->category,
                'symbol' => $unit->symbol,
                'names' => array_merge(['ar' => '', 'fr' => '', 'en' => ''], $unit->names),
                'factor_to_base' => $this->plain($unit->factor_to_base),
                'is_base' => $unit->isBase(),
                'is_active' => $unit->is_active,
                'decimals' => $unit->decimals,
                'decimals_locked' => $usedBy > 0,
                'used_by' => $usedBy,
                'factor_locked' => $unit->isBase() || $usedBy > 0,
            ],
        ]);
    }

    public function update(UpdateUnitRequest $request, UnitOfMeasure $unit, UpdateUnit $updateUnit): RedirectResponse
    {
        $data = $request->validated();

        try {
            $updateUnit->handle($request->user(), $unit, new UnitChanges(
                names: $this->names($data),
                symbol: $data['symbol'],
                isActive: filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
                factorToBase: $data['factor_to_base'] ?? null,
                decimals: isset($data['decimals']) ? (int) $data['decimals'] : null,
            ));
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return redirect()
            ->route('inventory.units.index')
            ->with('success', __('Unit :code saved.', ['code' => $unit->code]));
    }

    /** @param array<string, mixed> $data @return array<string, ?string> */
    private function names(array $data): array
    {
        $names = (array) ($data['names'] ?? []);

        return ['ar' => $names['ar'] ?? null, 'fr' => $names['fr'] ?? null, 'en' => $names['en'] ?? null];
    }

    /** 0.01000000 is shown as 0.01 and 1.00000000 as 1. */
    private function plain(string $factor): string
    {
        return str_contains($factor, '.') ? rtrim(rtrim($factor, '0'), '.') : $factor;
    }

    /** @return list<array{value: string, base: string}> each category and the symbol of its base unit */
    private function categoryOptions(): array
    {
        $bases = UnitOfMeasure::query()->whereNotNull('base_category')->pluck('symbol', 'base_category');

        return array_map(
            static fn (UnitCategory $category): array => ['value' => $category->value, 'base' => (string) ($bases[$category->value] ?? '')],
            UnitCategory::cases(),
        );
    }

    /** Matches the code, the symbol or a name in any language, ignoring capitals. */
    private function search($query, string $term): void
    {
        $like = '%' . addcslashes(mb_strtolower($term), '%_\\') . '%';

        $query->where(function ($q) use ($like) {
            $q->whereRaw('LOWER(code) LIKE ?', [$like])->orWhereRaw('LOWER(symbol) LIKE ?', [$like]);

            foreach (['ar', 'fr', 'en'] as $locale) {
                $q->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(names, '\$.{$locale}'))) LIKE ?", [$like]);
            }
        });
    }
}
