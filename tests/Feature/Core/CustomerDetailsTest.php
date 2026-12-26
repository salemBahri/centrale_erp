<?php

namespace Tests\Feature\Core;

use App\Domain\Core\Parties\AddressKind;
use App\Domain\Core\Parties\AdvanceType;
use App\Domain\Core\Parties\SalesChannel;
use App\Models\AuditLog;
use App\Models\Core\Customer;
use App\Models\Core\CustomerAddress;
use App\Models\Core\Supplier;
use App\Models\User;
use App\Support\Access\RoleMatrix;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerDetailsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $sales;
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->userWithRole(RoleMatrix::ADMINISTRATION);
        $this->sales = $this->userWithRole(RoleMatrix::SALES);
        $this->member = $this->userWithRole(RoleMatrix::WORKSHOP_SUPERVISOR);
        $this->seed(SettingsSeeder::class);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Ben Salah SARL',
            'kind' => 'company',
            'phone' => '+216 71 000 111',
            'tax_id' => '1234567/A',
            'sales_channel' => 'whatsapp',
            'advance_type' => 'percentage',
            'advance_value' => '30',
        ], $override);
    }

    private function editPayload(array $override = []): array
    {
        return $this->payload(array_merge(['is_active' => true], $override));
    }

    private function customer(array $override = []): Customer
    {
        return Customer::factory()->create(array_merge(['code' => 'TST-00001', 'name' => 'Ben Ali', 'phone' => '+216 71 000 111', 'tax_id' => '1234567/A'], $override));
    }

    // ------------------------------------------------------------ kinds

    public function test_each_list_offers_its_own_kinds(): void
    {
        $this->actingAs($this->admin)->get(route('customers.index'))
            ->assertInertia(fn (Assert $page) => $page->where('kinds', ['company', 'individual', 'architect', 'shop']));
        $this->actingAs($this->admin)->get(route('suppliers.index'))
            ->assertInertia(fn (Assert $page) => $page->where('kinds', ['company', 'individual']));
    }

    public function test_a_customer_can_be_an_architect_or_a_shop_but_a_supplier_cannot(): void
    {
        foreach (['architect', 'shop'] as $kind) {
            $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload(['kind' => $kind, 'phone' => '', 'tax_id' => '']))->assertRedirect();
            $this->actingAs($this->admin)->postJson(route('suppliers.store'), $this->payload(['kind' => $kind]))->assertJsonValidationErrors('kind');
        }

        $this->assertSame(2, Customer::count());
        $this->assertSame(0, Supplier::count());
    }

    public function test_the_list_filters_by_a_kind_only_its_list_has(): void
    {
        $this->customer(['kind' => 'architect']);

        $this->actingAs($this->admin)->get(route('customers.index', ['kind' => 'architect']))
            ->assertInertia(fn (Assert $page) => $page->has('parties.data', 1)->where('filters.kind', 'architect'));
        $this->actingAs($this->admin)->get(route('suppliers.index', ['kind' => 'architect']))
            ->assertInertia(fn (Assert $page) => $page->where('filters.kind', ''));
    }

    // ------------------------------------------------------------ terms

    public function test_the_sales_channel_and_the_default_advance_are_saved(): void
    {
        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload())->assertRedirect();

        $customer = Customer::sole();

        $this->assertSame(SalesChannel::Whatsapp, $customer->sales_channel);
        $this->assertSame(AdvanceType::Percentage, $customer->advance_type);
        $this->assertSame('30.000', $customer->advance_value);
    }

    public function test_a_customer_without_terms_has_no_channel_and_no_advance(): void
    {
        $this->actingAs($this->admin)->postJson(route('customers.store'), ['name' => 'Simple', 'kind' => 'individual'])->assertRedirect();

        $customer = Customer::sole();

        $this->assertNull($customer->sales_channel);
        $this->assertSame(AdvanceType::None, $customer->advance_type);
        $this->assertNull($customer->advance_value);
    }

    public function test_no_advance_means_no_value(): void
    {
        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload(['advance_type' => 'none', 'advance_value' => '50']))->assertRedirect();

        $this->assertNull(Customer::sole()->advance_value);
    }

    public function test_the_terms_are_checked(): void
    {
        foreach ([
            ['advance_value', ['advance_type' => 'percentage', 'advance_value' => '101']],
            ['advance_value', ['advance_type' => 'percentage', 'advance_value' => '0']],
            ['advance_value', ['advance_type' => 'percentage', 'advance_value' => '']],
            ['advance_value', ['advance_type' => 'fixed', 'advance_value' => '0']],
            ['advance_value', ['advance_type' => 'fixed', 'advance_value' => '']],
            ['advance_value', ['advance_type' => 'fixed', 'advance_value' => '12.3456']],
            ['advance_value', ['advance_type' => 'fixed', 'advance_value' => 'abc']],
            ['advance_type', ['advance_type' => 'weekly']],
            ['sales_channel', ['sales_channel' => 'radio']],
        ] as [$field, $override]) {
            $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload($override))->assertJsonValidationErrors($field);
        }

        $this->assertSame(0, Customer::count());
    }

    public function test_a_fixed_advance_and_a_full_share_are_accepted(): void
    {
        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload(['advance_type' => 'fixed', 'advance_value' => '250.5', 'phone' => '', 'tax_id' => '']))->assertRedirect();
        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload(['advance_type' => 'percentage', 'advance_value' => '100', 'phone' => '', 'tax_id' => '']))->assertRedirect();

        $this->assertSame(['250.500', '100.000'], Customer::orderBy('id')->pluck('advance_value')->all());
    }

    public function test_the_terms_can_be_changed_and_are_shown_on_the_edit_page(): void
    {
        $customer = $this->customer();

        $this->actingAs($this->admin)->putJson(route('customers.update', $customer->id), $this->editPayload(['sales_channel' => 'facebook', 'advance_type' => 'fixed', 'advance_value' => '12.5']))
            ->assertRedirect(route('customers.index'));

        $this->actingAs($this->admin)->get(route('customers.edit', $customer->id))->assertInertia(fn (Assert $page) => $page
            ->where('party.sales_channel', 'facebook')->where('party.advance_type', 'fixed')->where('party.advance_value', '12.5'));
    }

    public function test_a_supplier_has_no_terms(): void
    {
        $this->actingAs($this->admin)->postJson(route('suppliers.store'), $this->payload(['sales_channel' => 'radio', 'advance_type' => 'weekly']))->assertRedirect();

        $supplier = Supplier::sole();

        $this->actingAs($this->admin)->get(route('suppliers.edit', $supplier->id))->assertInertia(fn (Assert $page) => $page
            ->where('party.sales_channel', null)->where('party.advance_type', null)->where('addresses', []));
    }

    // ------------------------------------------------------- duplicates

    public function test_a_customer_with_a_phone_another_customer_has_is_warned_and_can_save_anyway(): void
    {
        $this->customer();

        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload(['phone' => '+216 (71) 000-111', 'tax_id' => '']))
            ->assertSessionHasErrors('duplicate');

        $this->assertSame(1, Customer::count());
        $this->assertStringContainsString('TST-00001', session('errors')->first('duplicate'));

        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload(['phone' => '+216 (71) 000-111', 'tax_id' => '', 'confirm_duplicate' => true]))
            ->assertRedirect();

        $this->assertSame(2, Customer::count());
    }

    public function test_the_same_tax_id_warns_too(): void
    {
        $this->customer();

        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload(['phone' => '', 'tax_id' => ' 1234567 / a ']))
            ->assertSessionHasErrors('duplicate');

        $this->assertSame(1, Customer::count());
    }

    public function test_nothing_warns_when_phone_and_tax_id_are_new_or_empty(): void
    {
        $this->customer(['phone' => null, 'tax_id' => null]);

        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload(['phone' => '+216 22 333 444', 'tax_id' => '7654321/B']))->assertRedirect();
        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload(['phone' => '', 'tax_id' => '']))->assertRedirect();

        $this->assertSame(3, Customer::count());
    }

    public function test_the_lists_do_not_warn_about_each_other_and_suppliers_are_not_warned(): void
    {
        Supplier::factory()->create(['phone' => '+216 71 000 111', 'tax_id' => '1234567/A']);

        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload())->assertRedirect();
        $this->actingAs($this->admin)->postJson(route('suppliers.store'), $this->payload())->assertRedirect();

        $this->assertSame(1, Customer::count());
        $this->assertSame(2, Supplier::count());
    }

    public function test_a_changed_phone_that_another_customer_has_warns_but_a_record_saved_as_it_is_does_not(): void
    {
        $first = $this->customer();
        $second = $this->customer(['code' => 'TST-00002', 'phone' => '+216 22 333 444', 'tax_id' => '7654321/B']);

        $this->actingAs($this->admin)->putJson(route('customers.update', $second->id), $this->editPayload(['phone' => '+216 71 000 111', 'tax_id' => '7654321/B']))
            ->assertSessionHasErrors('duplicate');
        $this->assertSame('+216 22 333 444', $second->fresh()->phone);

        $this->actingAs($this->admin)->putJson(route('customers.update', $second->id), $this->editPayload(['phone' => '+216 71 000 111', 'tax_id' => '7654321/B', 'confirm_duplicate' => true]))
            ->assertRedirect();

        $this->actingAs($this->admin)->putJson(route('customers.update', $second->id), $this->editPayload(['name' => 'Renamed', 'phone' => '+216 71 000 111', 'tax_id' => '7654321/B']))
            ->assertRedirect();

        $this->assertSame('Renamed', $second->fresh()->name);
        $this->assertSame('Ben Ali', $first->fresh()->name);
    }

    public function test_the_phone_is_indexed_for_the_search_and_the_warning(): void
    {
        $this->assertTrue(Schema::hasIndex('customers', ['phone']));
        $this->assertTrue(Schema::hasIndex('suppliers', ['phone']));
    }

    // -------------------------------------------------------- addresses

    private function address(array $override = []): array
    {
        return array_merge([
            'kind' => 'delivery',
            'label' => ' Showroom ',
            'address_line' => ' 12 rue de Carthage ',
            'city' => 'Tunis',
            'governorate' => 'Tunis',
            'country' => 'tn',
        ], $override);
    }

    public function test_an_address_is_added_with_clean_details_and_audited(): void
    {
        $customer = $this->customer();

        $this->actingAs($this->admin)->postJson(route('customers.addresses.store', $customer->id), $this->address())
            ->assertRedirect()->assertSessionHas('success', __('Address added.'));

        $address = $customer->addresses()->sole();

        $this->assertSame(AddressKind::Delivery, $address->kind);
        $this->assertSame('Showroom', $address->label);
        $this->assertSame('12 rue de Carthage', $address->address_line);
        $this->assertSame('TN', $address->country);
        $this->assertTrue($address->is_active);
        $this->assertFalse($address->is_default);

        $log = AuditLog::forSubject($address)->where('event', 'created')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
    }

    public function test_those_who_sell_may_add_addresses_and_the_others_may_not(): void
    {
        $customer = $this->customer();

        $this->postJson(route('customers.addresses.store', $customer->id), $this->address())->assertUnauthorized();
        $this->actingAs($this->member)->postJson(route('customers.addresses.store', $customer->id), $this->address())->assertForbidden();
        $this->actingAs($this->sales)->postJson(route('customers.addresses.store', $customer->id), $this->address())->assertRedirect();

        $this->assertSame(1, CustomerAddress::count());
    }

    public function test_bad_address_entries_are_refused_field_by_field(): void
    {
        $customer = $this->customer();

        foreach ([
            ['kind', ['kind' => '']],
            ['kind', ['kind' => 'pickup']],
            ['address_line', ['address_line' => '']],
            ['address_line', ['address_line' => str_repeat('x', 151)]],
            ['label', ['label' => str_repeat('x', 101)]],
            ['city', ['city' => str_repeat('x', 101)]],
            ['governorate', ['governorate' => str_repeat('x', 101)]],
            ['country', ['country' => 'TUN']],
        ] as [$field, $override]) {
            $this->actingAs($this->admin)->postJson(route('customers.addresses.store', $customer->id), $this->address($override))->assertJsonValidationErrors($field);
        }

        $this->assertSame(0, CustomerAddress::count());
    }

    public function test_a_customer_has_one_default_address_of_each_kind(): void
    {
        $customer = $this->customer();

        $post = fn (array $override) => $this->actingAs($this->admin)->postJson(route('customers.addresses.store', $customer->id), $this->address($override))->assertRedirect();

        $post(['address_line' => 'First', 'is_default' => true]);
        $post(['address_line' => 'Billing', 'kind' => 'billing', 'is_default' => true]);
        $post(['address_line' => 'Second', 'is_default' => true]);

        $defaults = $customer->addresses()->where('is_default', true)->orderBy('id')->pluck('address_line')->all();

        $this->assertSame(['Billing', 'Second'], $defaults);
    }

    public function test_an_address_is_changed_and_switched_off_never_deleted(): void
    {
        $customer = $this->customer();
        $address = $customer->addresses()->create(['kind' => 'delivery', 'address_line' => 'Old street']);

        $this->actingAs($this->admin)->putJson(route('customers.addresses.update', [$customer->id, $address->id]), $this->address([
            'address_line' => 'New street', 'is_default' => true, 'is_active' => false,
        ]))->assertRedirect()->assertSessionHas('success', __('Address saved.'));

        $saved = $address->fresh();

        $this->assertSame('New street', $saved->address_line);
        $this->assertTrue($saved->is_default);
        $this->assertFalse($saved->is_active);
        $this->assertSame(1, CustomerAddress::count());
        $this->assertSame(1, AuditLog::forSubject($address)->where('event', 'updated')->count());
    }

    public function test_an_address_of_another_customer_is_not_reachable(): void
    {
        $mine = $this->customer();
        $other = $this->customer(['code' => 'TST-00002', 'phone' => null, 'tax_id' => null]);
        $theirs = $other->addresses()->create(['kind' => 'billing', 'address_line' => 'Their street']);

        $this->actingAs($this->admin)->putJson(route('customers.addresses.update', [$mine->id, $theirs->id]), $this->address(['is_active' => true]))->assertNotFound();

        $this->assertSame('Their street', $theirs->fresh()->address_line);
    }

    public function test_the_edit_page_carries_the_addresses_of_a_customer(): void
    {
        $customer = $this->customer();
        $customer->addresses()->create(['kind' => 'billing', 'address_line' => 'Main street', 'is_default' => true]);
        $customer->addresses()->create(['kind' => 'delivery', 'address_line' => 'Depot', 'is_active' => false]);

        $this->actingAs($this->admin)->get(route('customers.edit', $customer->id))->assertInertia(fn (Assert $page) => $page
            ->has('addresses', 2)
            ->where('addresses.0.kind', 'billing')->where('addresses.0.is_default', true)
            ->where('addresses.1.address_line', 'Depot')->where('addresses.1.is_active', false));
    }
}
