<?php

namespace App\Http\Controllers\Core;

use App\Actions\Core\AddContact;
use App\Actions\Core\ContactDetails;
use App\Actions\Core\CreateParty;
use App\Actions\Core\CustomerTerms;
use App\Actions\Core\FindDuplicateCustomers;
use App\Actions\Core\PartyDetails;
use App\Actions\Core\UpdateContact;
use App\Actions\Core\UpdateParty;
use App\Domain\Core\Parties\PartyKind;
use App\Domain\Core\Parties\PartyType;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\ContactRequest;
use App\Http\Requests\Core\StorePartyRequest;
use App\Http\Requests\Core\UpdatePartyRequest;
use App\Models\Core\Contact;
use App\Models\Core\Customer;
use App\Models\Core\CustomerAddress;
use App\Models\Core\Party;
use App\Models\Core\Supplier;
use App\Models\Core\SupplierRating;
use App\Support\Http\DomainErrorMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The screens of customers and suppliers. The route says which list (through
 * its "type" default); the lists never mix.
 *
 * Laravel hands plain route values to a method by position, not by name: the
 * values written in the address come first ({party}, {contact}), the route's
 * "type" default comes last. Keep $type after them in every method.
 */
class PartyController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request, string $type): Response
    {
        $type = PartyType::from($type);
        Gate::authorize($type->viewPermission());

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'kind' => $this->kindOf($type, (string) $request->query('kind', '')),
            'show_inactive' => $request->boolean('show_inactive'),
        ];

        $parties = $this->model($type)::query()
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $like = '%' . addcslashes($filters['search'], '%_\\') . '%';

                $query->where(function ($q) use ($like) {
                    foreach (['code', 'name', 'phone', 'email', 'tax_id'] as $column) {
                        $q->orWhere($column, 'like', $like);
                    }
                });
            })
            ->when($filters['kind'] !== '', fn ($query) => $query->where('kind', $filters['kind']))
            ->when(!$filters['show_inactive'], fn ($query) => $query->where('is_active', true))
            ->orderBy('code')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Party $party): array => [
                'id' => $party->id,
                'code' => $party->code,
                'name' => $party->name,
                'kind' => $party->kind->value,
                'phone' => $party->phone,
                'email' => $party->email,
                'city' => $party->city,
                'is_active' => $party->is_active,
            ]);

        return Inertia::render('Partners/Index', [
            'type' => $type->value,
            'parties' => $parties,
            'filters' => $filters,
            'kinds' => $this->kinds($type),
            'can' => ['manage' => Gate::allows($type->managePermission())],
        ]);
    }

    public function create(string $type): Response
    {
        $type = PartyType::from($type);
        Gate::authorize($type->managePermission());

        return Inertia::render('Partners/Create', ['type' => $type->value, 'kinds' => $this->kinds($type)]);
    }

    public function store(StorePartyRequest $request, string $type, CreateParty $createParty, FindDuplicateCustomers $duplicates): RedirectResponse
    {
        $type = PartyType::from($type);
        $data = $request->validated();

        if ($type === PartyType::Customer && !$request->boolean('confirm_duplicate')) {
            $warning = $this->duplicateWarning($duplicates, $data['phone'] ?? null, $data['tax_id'] ?? null, null);

            if ($warning !== null) {
                return back()->withInput()->withErrors(['duplicate' => $warning]);
            }
        }

        try {
            $party = $createParty->handle($request->user(), $type, $this->details($type, $data, true));
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return redirect()
            ->route("{$this->segment($type)}.edit", $party->id)
            ->with('success', $this->message($type, 'created', $party->code));
    }

    public function edit(string $party, string $type): Response
    {
        $type = PartyType::from($type);
        Gate::authorize($type->managePermission());

        $found = $this->find($type, $party);
        $customer = $found instanceof Customer ? $found : null;

        return Inertia::render('Partners/Edit', [
            ...$this->ratingProps($found),
            'type' => $type->value,
            'kinds' => $this->kinds($type),
            'party' => [
                'id' => $found->id,
                'code' => $found->code,
                'name' => $found->name,
                'kind' => $found->kind->value,
                'phone' => $found->phone,
                'email' => $found->email,
                'address_line' => $found->address_line,
                'city' => $found->city,
                'governorate' => $found->governorate,
                'country' => $found->country,
                'tax_id' => $found->tax_id,
                'notes' => $found->notes,
                'is_active' => $found->is_active,
                'payment_terms' => $found instanceof Supplier ? $found->payment_terms : null,
                'sales_channel' => $customer?->sales_channel?->value,
                'advance_type' => $customer?->advance_type?->value,
                'advance_value' => $customer?->advance_value === null ? null : $this->plain((string) $customer->advance_value),
            ],
            'contacts' => $found->contacts()->orderBy('id')->get()->map(fn (Contact $contact): array => [
                'id' => $contact->id,
                'name' => $contact->name,
                'role' => $contact->role,
                'phone' => $contact->phone,
                'email' => $contact->email,
                'is_active' => $contact->is_active,
            ])->all(),
            'addresses' => $customer === null ? [] : $customer->addresses()->orderBy('id')->get()->map(fn (CustomerAddress $address): array => [
                'id' => $address->id,
                'kind' => $address->kind->value,
                'label' => $address->label,
                'address_line' => $address->address_line,
                'city' => $address->city,
                'governorate' => $address->governorate,
                'country' => $address->country,
                'is_default' => $address->is_default,
                'is_active' => $address->is_active,
            ])->all(),
        ]);
    }

    public function update(UpdatePartyRequest $request, string $party, string $type, UpdateParty $updateParty, FindDuplicateCustomers $duplicates): RedirectResponse
    {
        $type = PartyType::from($type);
        $found = $this->find($type, $party);
        $data = $request->validated();

        if ($type === PartyType::Customer && !$request->boolean('confirm_duplicate') && $this->contactDataChanged($found, $data)) {
            $warning = $this->duplicateWarning($duplicates, $data['phone'] ?? null, $data['tax_id'] ?? null, $found->id);

            if ($warning !== null) {
                return back()->withInput()->withErrors(['duplicate' => $warning]);
            }
        }

        try {
            $updateParty->handle($request->user(), $found, $this->details($type, $data, filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN)));
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return redirect()
            ->route("{$this->segment($type)}.index")
            ->with('success', $this->message($type, 'saved', $found->code));
    }

    public function storeContact(ContactRequest $request, string $party, string $type, AddContact $addContact): RedirectResponse
    {
        $found = $this->find(PartyType::from($type), $party);

        try {
            $addContact->handle($request->user(), $found, $this->contactDetails($request->validated(), true));
        } catch (DomainRuleException $e) {
            return back()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return back()->with('success', __('Contact added.'));
    }

    public function updateContact(ContactRequest $request, string $party, string $contact, string $type, UpdateContact $updateContact): RedirectResponse
    {
        $found = $this->find(PartyType::from($type), $party);
        $contactModel = $found->contacts()->findOrFail($contact);

        try {
            $updateContact->handle(
                $request->user(),
                $contactModel,
                $this->contactDetails($request->validated(), filter_var($request->validated('is_active'), FILTER_VALIDATE_BOOLEAN)),
            );
        } catch (DomainRuleException $e) {
            return back()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return back()->with('success', __('Contact saved.'));
    }

    /** The current rating and the latest ratings of a supplier; customers are not rated. @return array<string, mixed> */
    private function ratingProps(Party $party): array
    {
        if (!$party instanceof Supplier) {
            return ['rating' => null, 'ratings' => []];
        }

        $rows = $party->ratings()->with('rater:id,name')->orderByDesc('id')->limit(20)->get()
            ->map(fn (SupplierRating $rating): array => [
                'id' => $rating->id,
                'stars' => $rating->stars,
                'note' => $rating->note,
                'rated_by_name' => $rating->rater?->name,
                'rated_at' => $rating->created_at?->format('Y-m-d H:i'),
            ])->all();

        return ['rating' => $rows[0] ?? null, 'ratings' => $rows];
    }

    /** @return class-string<Party> */
    private function model(PartyType $type): string
    {
        return $type === PartyType::Customer ? Customer::class : Supplier::class;
    }

    /** Route parameters arrive as text; the routes only allow digits. */
    private function find(PartyType $type, string $id): Party
    {
        return $this->model($type)::query()->findOrFail($id);
    }

    private function segment(PartyType $type): string
    {
        return $type === PartyType::Customer ? 'customers' : 'suppliers';
    }

    private function message(PartyType $type, string $what, string $code): string
    {
        return match ([$type, $what]) {
            [PartyType::Customer, 'created'] => __('Customer :code created.', ['code' => $code]),
            [PartyType::Customer, 'saved'] => __('Customer :code saved.', ['code' => $code]),
            [PartyType::Supplier, 'created'] => __('Supplier :code created.', ['code' => $code]),
            [PartyType::Supplier, 'saved'] => __('Supplier :code saved.', ['code' => $code]),
        };
    }

    /** @param array<string, mixed> $data */
    private function details(PartyType $type, array $data, bool $isActive): PartyDetails
    {
        return new PartyDetails(
            name: $data['name'],
            kind: PartyKind::from($data['kind']),
            phone: $data['phone'] ?? null,
            email: $data['email'] ?? null,
            addressLine: $data['address_line'] ?? null,
            city: $data['city'] ?? null,
            governorate: $data['governorate'] ?? null,
            country: $data['country'] ?? null,
            taxId: $data['tax_id'] ?? null,
            notes: $data['notes'] ?? null,
            isActive: $isActive,
            paymentTerms: $type === PartyType::Supplier ? ($data['payment_terms'] ?? null) : null,
            customerTerms: $type === PartyType::Customer
                ? CustomerTerms::fromInput($data['sales_channel'] ?? null, $data['advance_type'] ?? null, $data['advance_value'] ?? null)
                : null,
        );
    }

    /** @param array<string, mixed> $data */
    private function contactDetails(array $data, bool $isActive): ContactDetails
    {
        return new ContactDetails(
            name: $data['name'],
            role: $data['role'] ?? null,
            phone: $data['phone'] ?? null,
            email: $data['email'] ?? null,
            isActive: $isActive,
        );
    }

    /** @return list<string> */
    private function kinds(PartyType $type): array
    {
        return array_map(static fn (PartyKind $kind): string => $kind->value, $type->kinds());
    }

    /** The kind asked for in the address, if this list has it. */
    private function kindOf(PartyType $type, string $raw): string
    {
        return in_array($raw, $this->kinds($type), true) ? $raw : '';
    }

    /** Only a new or changed phone or tax ID is checked: a record saved as it is does not warn again. @param array<string, mixed> $data */
    private function contactDataChanged(Party $party, array $data): bool
    {
        $phone = trim((string) ($data['phone'] ?? ''));
        $tax = strtoupper(str_replace(' ', '', trim((string) ($data['tax_id'] ?? ''))));

        return $phone !== (string) $party->phone || $tax !== (string) $party->tax_id;
    }

    private function duplicateWarning(FindDuplicateCustomers $duplicates, ?string $phone, ?string $taxId, ?int $exceptId): ?string
    {
        $found = $duplicates->handle($phone, $taxId, $exceptId);

        if ($found->isEmpty()) {
            return null;
        }

        return __('Another customer already has the same phone or tax ID: :list.', [
            'list' => $found->map(fn (Customer $customer): string => $customer->code . ' ' . $customer->name)->implode(', '),
        ]);
    }

    /** 30.000 is shown as 30 and 12.500 as 12.5. */
    private function plain(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}
