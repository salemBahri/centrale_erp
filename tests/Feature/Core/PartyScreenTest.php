<?php

namespace Tests\Feature\Core;

use App\Domain\Core\Parties\PartyKind;
use App\Domain\Shared\SettingKey;
use App\Models\Core\Contact;
use App\Models\Core\Customer;
use App\Models\Core\Party;
use App\Models\Core\Supplier;
use App\Models\Setting;
use App\Models\User;
use App\Support\Access\RoleMatrix;
use App\Support\Settings\DatabaseSettings;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PartyScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->userWithRole(RoleMatrix::ADMINISTRATION);
        $this->member = $this->userWithRole(RoleMatrix::WORKSHOP_SUPERVISOR);
        $this->seed(SettingsSeeder::class);
    }

    /** @return array<string, array{0: string, 1: string, 2: class-string<Party>, 3: string}> type, route prefix, model, code prefix */
    public static function lists(): array
    {
        return [
            'customers' => ['customer', 'customers', Customer::class, 'CLI'],
            'suppliers' => ['supplier', 'suppliers', Supplier::class, 'FOU'],
        ];
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Ben Salah SARL',
            'kind' => 'company',
            'phone' => '+216 71 000 111',
            'email' => 'contact@bensalah.tn',
            'address_line' => '12 rue de Carthage',
            'city' => 'Tunis',
            'governorate' => 'Tunis',
            'country' => 'tn',
            'tax_id' => '1234567/A',
            'notes' => 'Pays comptant.',
        ], $override);
    }

    private function editPayload(array $override = []): array
    {
        return array_merge($this->payload(), ['is_active' => true], $override);
    }

    // ---------------------------------------------------------------- list

    #[DataProvider('lists')]
    public function test_the_list_is_for_the_administrator_only(string $type, string $prefix): void
    {
        $this->get(route("{$prefix}.index"))->assertRedirect(route('login'));
        $this->actingAs($this->member)->get(route("{$prefix}.index"))->assertForbidden();

        $this->actingAs($this->admin)->get(route("{$prefix}.index"))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partners/Index')->where('type', $type)->where('can.manage', true)->where('kinds', $type === 'customer' ? ['company', 'individual', 'architect', 'shop'] : ['company', 'individual']));
    }

    #[DataProvider('lists')]
    public function test_a_row_carries_what_the_list_shows(string $type, string $prefix, string $model): void
    {
        $model::factory()->create(['code' => 'TST-00001', 'name' => 'Ben Salah', 'kind' => PartyKind::Individual, 'phone' => '+216 71 000 111', 'city' => 'Sfax']);

        $this->actingAs($this->admin)->get(route("{$prefix}.index"))->assertInertia(fn (Assert $page) => $page
            ->has('parties.data.0', fn (Assert $row) => $row
                ->where('code', 'TST-00001')->where('name', 'Ben Salah')->where('kind', 'individual')
                ->where('phone', '+216 71 000 111')->where('city', 'Sfax')->where('is_active', true)->etc()));
    }

    public function test_the_two_lists_never_mix(): void
    {
        Customer::factory()->create(['code' => 'TST-00001']);
        Supplier::factory()->count(2)->create();

        $this->actingAs($this->admin)->get(route('customers.index'))->assertInertia(fn (Assert $page) => $page->has('parties.data', 1));
        $this->actingAs($this->admin)->get(route('suppliers.index'))->assertInertia(fn (Assert $page) => $page->has('parties.data', 2));
    }

    #[DataProvider('lists')]
    public function test_inactive_ones_are_hidden_unless_asked_for_and_kind_filters(string $type, string $prefix, string $model): void
    {
        $model::factory()->create(['code' => 'TST-00001']);
        $model::factory()->inactive()->create(['code' => 'TST-00002']);
        $model::factory()->create(['code' => 'TST-00003', 'kind' => PartyKind::Individual]);

        $get = fn (array $query) => $this->actingAs($this->admin)->get(route("{$prefix}.index", $query));

        $get([])->assertInertia(fn (Assert $page) => $page->has('parties.data', 2));
        $get(['show_inactive' => 1])->assertInertia(fn (Assert $page) => $page->has('parties.data', 3)->where('filters.show_inactive', true));
        $get(['kind' => 'individual'])->assertInertia(fn (Assert $page) => $page->has('parties.data', 1)->where('parties.data.0.code', 'TST-00003'));
        $get(['kind' => 'alien'])->assertInertia(fn (Assert $page) => $page->has('parties.data', 2)->where('filters.kind', ''));
    }

    #[DataProvider('lists')]
    public function test_the_search_finds_a_code_a_name_a_phone_an_email_or_a_tax_id(string $type, string $prefix, string $model): void
    {
        $model::factory()->create(['code' => 'TST-00001', 'name' => 'Meubles Ben Salah', 'phone' => '+216 71 000 111', 'email' => 'a@bensalah.tn', 'tax_id' => '1234567/A']);
        $model::factory()->create(['code' => 'TST-00002', 'name' => 'Autre', 'phone' => '+216 22 333 444', 'email' => 'x@autre.tn', 'tax_id' => '7654321/B']);

        $codes = fn (string $term) => collect(Assert::fromTestResponse($this->actingAs($this->admin)->get(route("{$prefix}.index", ['search' => $term])))->toArray()['props']['parties']['data'])
            ->pluck('code')->all();

        $this->assertSame(['TST-00001'], $codes('tst-00001'));
        $this->assertSame(['TST-00001'], $codes('BEN SALAH'));
        $this->assertSame(['TST-00002'], $codes('22 333'));
        $this->assertSame(['TST-00001'], $codes('@bensalah'));
        $this->assertSame(['TST-00002'], $codes('7654321'));
        $this->assertSame([], $codes('nothing like this'));
        $this->assertSame(['TST-00001', 'TST-00002'], $codes('tst'));
    }

    #[DataProvider('lists')]
    public function test_it_shows_25_a_page_in_code_order(string $type, string $prefix, string $model): void
    {
        $model::factory()->count(30)->sequence(fn ($s) => ['code' => sprintf('TST-%05d', $s->index + 1)])->create();

        $this->actingAs($this->admin)->get(route("{$prefix}.index"))->assertInertia(fn (Assert $page) => $page
            ->has('parties.data', 25)->where('parties.total', 30)->where('parties.data.0.code', 'TST-00001')
            ->where('parties.next_page_url', fn ($url) => str_contains($url, 'page=2')));
    }

    // -------------------------------------------------------------- create

    #[DataProvider('lists')]
    public function test_the_form_is_for_the_administrator_only(string $type, string $prefix): void
    {
        $this->actingAs($this->member)->get(route("{$prefix}.create"))->assertForbidden();

        $this->actingAs($this->admin)->get(route("{$prefix}.create"))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Partners/Create')->where('type', $type));
    }

    #[DataProvider('lists')]
    public function test_an_administrator_adds_one_with_clean_details_and_gets_its_code(string $type, string $prefix, string $model, string $codePrefix): void
    {
        $response = $this->actingAs($this->admin)->postJson(route("{$prefix}.store"), $this->payload([
            'name' => '  Ben Salah SARL ', 'email' => ' Contact@BenSalah.TN ', 'tax_id' => ' 1234567 / a ',
        ]));

        $party = $model::sole();

        $response->assertRedirect(route("{$prefix}.edit", $party->id));
        $this->assertSame("{$codePrefix}-00001", $party->code);
        $this->assertSame('Ben Salah SARL', $party->name);
        $this->assertSame(PartyKind::Company, $party->kind);
        $this->assertSame('contact@bensalah.tn', $party->email);
        $this->assertSame('TN', $party->country);
        $this->assertSame('1234567/A', $party->tax_id);
        $this->assertTrue($party->is_active);
        $this->assertSame(0, ($type === 'customer' ? Supplier::count() : Customer::count()));
    }

    public function test_the_flash_message_names_the_list(): void
    {
        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload())
            ->assertSessionHas('success', __('Customer :code created.', ['code' => 'CLI-00001']));

        $this->actingAs($this->admin)->postJson(route('suppliers.store'), $this->payload())
            ->assertSessionHas('success', __('Supplier :code created.', ['code' => 'FOU-00001']));
    }

    #[DataProvider('lists')]
    public function test_only_a_name_and_a_kind_are_needed(string $type, string $prefix, string $model): void
    {
        $this->actingAs($this->admin)->postJson(route("{$prefix}.store"), ['name' => 'Simple', 'kind' => 'individual'])->assertRedirect();

        $party = $model::sole();

        $this->assertNull($party->phone);
        $this->assertNull($party->email);
        $this->assertNull($party->tax_id);
        $this->assertSame(PartyKind::Individual, $party->kind);
    }

    #[DataProvider('lists')]
    public function test_those_who_may_not_manage_cannot_add(string $type, string $prefix, string $model): void
    {
        $this->postJson(route("{$prefix}.store"), $this->payload())->assertUnauthorized();
        $this->actingAs($this->member)->postJson(route("{$prefix}.store"), $this->payload())->assertForbidden();

        $this->assertSame(0, $model::count());
    }

    #[DataProvider('lists')]
    public function test_bad_entries_are_refused_field_by_field_and_use_no_code(string $type, string $prefix, string $model): void
    {
        foreach ([
            ['name', ['name' => '']],
            ['name', ['name' => str_repeat('x', 151)]],
            ['kind', ['kind' => '']],
            ['kind', ['kind' => 'alien']],
            ['phone', ['phone' => 'call me']],
            ['phone', ['phone' => '123']],
            ['email', ['email' => 'not-an-email']],
            ['address_line', ['address_line' => str_repeat('x', 151)]],
            ['city', ['city' => str_repeat('x', 101)]],
            ['governorate', ['governorate' => str_repeat('x', 101)]],
            ['country', ['country' => 'TUN']],
            ['country', ['country' => '1A']],
            ['tax_id', ['tax_id' => 'a']],
            ['tax_id', ['tax_id' => 'bad*id']],
            ['notes', ['notes' => str_repeat('x', 2001)]],
        ] as [$field, $override]) {
            $this->actingAs($this->admin)->postJson(route("{$prefix}.store"), $this->payload($override))->assertJsonValidationErrors($field);
        }

        $this->assertSame(0, $model::count());

        $this->actingAs($this->admin)->postJson(route("{$prefix}.store"), $this->payload())->assertRedirect();
        $this->assertStringEndsWith('-00001', $model::sole()->code);
    }

    public function test_the_error_messages_are_in_the_language_of_the_person(): void
    {
        $this->withSession(['locale' => 'fr'])->actingAs($this->admin)
            ->postJson(route('customers.store'), $this->payload(['name' => '', 'phone' => 'x', 'email' => 'x', 'country' => 'TUN']))
            ->assertJsonPath('errors.name.0', 'Saisissez un nom de 150 caractères au maximum.')
            ->assertJsonPath('errors.phone.0', 'Saisissez un numéro de téléphone valide.')
            ->assertJsonPath('errors.email.0', 'Saisissez une adresse e-mail valide.')
            ->assertJsonPath('errors.country.0', 'Utilisez un code pays à deux lettres, par exemple TN.');
    }

    public function test_a_business_rule_that_refuses_is_shown_on_the_form(): void
    {
        Setting::where('key', SettingKey::CUSTOMER_CODE_PREFIX)->delete();
        app(DatabaseSettings::class)->forget();

        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload())->assertSessionHasErrors('form');

        $this->assertSame(0, Customer::count());
    }

    // ---------------------------------------------------------------- edit

    #[DataProvider('lists')]
    public function test_the_edit_page_carries_the_party_and_its_contacts(string $type, string $prefix, string $model): void
    {
        $party = $model::factory()->create(['code' => 'TST-00001', 'name' => 'Ben Salah', 'city' => 'Sfax', 'country' => 'TN']);
        $party->contacts()->create(['name' => 'Salma', 'role' => 'Achats']);
        $party->contacts()->create(['name' => 'Karim', 'is_active' => false]);

        $this->actingAs($this->admin)->get(route("{$prefix}.edit", $party->id))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Partners/Edit')->where('type', $type)
            ->has('party', fn (Assert $p) => $p->where('id', $party->id)->where('code', 'TST-00001')->where('name', 'Ben Salah')
                ->where('city', 'Sfax')->where('country', 'TN')->where('is_active', true)->etc())
            ->has('contacts', 2)
            ->where('contacts.0.name', 'Salma')->where('contacts.0.role', 'Achats')
            ->where('contacts.1.is_active', false));
    }

    public function test_the_edit_page_does_not_show_a_party_of_the_other_list(): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs($this->admin)->get(route('customers.edit', $supplier->id))->assertNotFound();
        $this->actingAs($this->admin)->get(route('suppliers.edit', 999999))->assertNotFound();
    }

    #[DataProvider('lists')]
    public function test_the_edit_page_is_for_the_administrator_only(string $type, string $prefix, string $model): void
    {
        $this->actingAs($this->member)->get(route("{$prefix}.edit", $model::factory()->create()->id))->assertForbidden();
    }

    // -------------------------------------------------------------- update

    #[DataProvider('lists')]
    public function test_it_saves_the_changes_and_never_the_code(string $type, string $prefix, string $model): void
    {
        $party = $model::factory()->create(['code' => 'TST-00001']);

        $this->actingAs($this->admin)->putJson(route("{$prefix}.update", $party->id), $this->editPayload([
            'name' => 'Nouveau nom', 'kind' => 'individual', 'is_active' => false, 'code' => 'HACK-1',
        ]))->assertRedirect(route("{$prefix}.index"));

        $saved = $party->fresh();

        $this->assertSame('TST-00001', $saved->code);
        $this->assertSame('Nouveau nom', $saved->name);
        $this->assertSame(PartyKind::Individual, $saved->kind);
        $this->assertFalse($saved->is_active);
        $this->assertSame('TN', $saved->country);
    }

    public function test_the_flash_message_of_a_change_names_the_list(): void
    {
        $customer = Customer::factory()->create(['code' => 'TST-00001']);
        $supplier = Supplier::factory()->create(['code' => 'TST-00001']);

        $this->actingAs($this->admin)->putJson(route('customers.update', $customer->id), $this->editPayload())
            ->assertSessionHas('success', __('Customer :code saved.', ['code' => 'TST-00001']));
        $this->actingAs($this->admin)->putJson(route('suppliers.update', $supplier->id), $this->editPayload())
            ->assertSessionHas('success', __('Supplier :code saved.', ['code' => 'TST-00001']));
    }

    #[DataProvider('lists')]
    public function test_optional_details_can_be_cleared(string $type, string $prefix, string $model): void
    {
        $party = $model::factory()->create(['phone' => '+216 71 000 111', 'email' => 'a@b.tn', 'tax_id' => '1234567/A']);

        $this->actingAs($this->admin)->putJson(route("{$prefix}.update", $party->id), $this->editPayload([
            'phone' => '', 'email' => '', 'tax_id' => '', 'country' => '', 'notes' => '',
        ]))->assertRedirect();

        $saved = $party->fresh();

        foreach (['phone', 'email', 'tax_id', 'country', 'notes'] as $field) {
            $this->assertNull($saved->{$field}, $field);
        }
    }

    #[DataProvider('lists')]
    public function test_bad_entries_are_refused_and_nothing_changes(string $type, string $prefix, string $model): void
    {
        $party = $model::factory()->create(['name' => 'Ancien']);

        foreach ([['name', ['name' => '']], ['email', ['email' => 'x']], ['phone', ['phone' => 'x']], ['is_active', ['is_active' => null]]] as [$field, $override]) {
            $this->actingAs($this->admin)->putJson(route("{$prefix}.update", $party->id), $this->editPayload($override))->assertJsonValidationErrors($field);
        }

        $this->assertSame('Ancien', $party->fresh()->name);
    }

    #[DataProvider('lists')]
    public function test_those_who_may_not_manage_cannot_change(string $type, string $prefix, string $model): void
    {
        $party = $model::factory()->create(['name' => 'Ancien']);

        $this->putJson(route("{$prefix}.update", $party->id), $this->editPayload())->assertUnauthorized();
        $this->actingAs($this->member)->putJson(route("{$prefix}.update", $party->id), $this->editPayload(['name' => 'Hacked']))->assertForbidden();

        $this->assertSame('Ancien', $party->fresh()->name);
    }

    // ------------------------------------------------------------ contacts

    #[DataProvider('lists')]
    public function test_a_contact_is_added_with_clean_details(string $type, string $prefix, string $model): void
    {
        $party = $model::factory()->create();

        $this->actingAs($this->admin)->postJson(route("{$prefix}.contacts.store", $party->id), [
            'name' => ' Salma ', 'role' => 'Achats', 'phone' => '+216 71 000 111', 'email' => ' S@Ben.TN ',
        ])->assertRedirect()->assertSessionHas('success', __('Contact added.'));

        $contact = $party->contacts()->sole();

        $this->assertSame('Salma', $contact->name);
        $this->assertSame('s@ben.tn', $contact->email);
        $this->assertTrue($contact->is_active);
    }

    #[DataProvider('lists')]
    public function test_bad_contact_entries_are_refused(string $type, string $prefix, string $model): void
    {
        $party = $model::factory()->create();

        foreach ([
            ['name', ['name' => '']],
            ['name', ['name' => str_repeat('x', 151)]],
            ['role', ['role' => str_repeat('x', 101)]],
            ['phone', ['phone' => 'x']],
            ['email', ['email' => 'x']],
        ] as [$field, $override]) {
            $this->actingAs($this->admin)->postJson(route("{$prefix}.contacts.store", $party->id), array_merge(['name' => 'Salma'], $override))
                ->assertJsonValidationErrors($field);
        }

        $this->assertSame(0, Contact::count());
    }

    #[DataProvider('lists')]
    public function test_a_contact_is_changed_and_switched_off(string $type, string $prefix, string $model): void
    {
        $party = $model::factory()->create();
        $contact = $party->contacts()->create(['name' => 'Salma']);

        $this->actingAs($this->admin)->putJson(route("{$prefix}.contacts.update", [$party->id, $contact->id]), [
            'name' => 'Salma B.', 'role' => 'Direction', 'phone' => '', 'email' => '', 'is_active' => false,
        ])->assertRedirect()->assertSessionHas('success', __('Contact saved.'));

        $saved = $contact->fresh();

        $this->assertSame('Salma B.', $saved->name);
        $this->assertSame('Direction', $saved->role);
        $this->assertFalse($saved->is_active);
        $this->assertSame(1, Contact::count());
    }

    #[DataProvider('lists')]
    public function test_a_contact_of_another_party_is_not_reachable(string $type, string $prefix, string $model): void
    {
        $mine = $model::factory()->create();
        $other = $model::factory()->create();
        $theirs = $other->contacts()->create(['name' => 'Karim']);

        $this->actingAs($this->admin)->putJson(route("{$prefix}.contacts.update", [$mine->id, $theirs->id]), ['name' => 'Hacked', 'is_active' => true])
            ->assertNotFound();

        $this->assertSame('Karim', $theirs->fresh()->name);
    }

    #[DataProvider('lists')]
    public function test_those_who_may_not_manage_cannot_touch_contacts(string $type, string $prefix, string $model): void
    {
        $party = $model::factory()->create();
        $contact = $party->contacts()->create(['name' => 'Salma']);

        $this->actingAs($this->member)->postJson(route("{$prefix}.contacts.store", $party->id), ['name' => 'X'])->assertForbidden();
        $this->actingAs($this->member)->putJson(route("{$prefix}.contacts.update", [$party->id, $contact->id]), ['name' => 'X', 'is_active' => true])->assertForbidden();

        $this->assertSame(1, Contact::count());
        $this->assertSame('Salma', $contact->fresh()->name);
    }

    public function test_the_contact_error_messages_are_in_the_language_of_the_person(): void
    {
        $party = Customer::factory()->create();

        $this->withSession(['locale' => 'fr'])->actingAs($this->admin)
            ->postJson(route('customers.contacts.store', $party->id), ['name' => '', 'email' => 'x'])
            ->assertJsonPath('errors.name.0', 'Saisissez un nom de 150 caractères au maximum.')
            ->assertJsonPath('errors.email.0', 'Saisissez une adresse e-mail valide.');
    }
}
