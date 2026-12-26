<?php

namespace Tests\Feature\Core;

use App\Domain\Core\Parties\PartyKind;
use App\Domain\Core\Parties\PartyType;
use App\Models\Core\Contact;
use App\Models\Core\Customer;
use App\Models\Core\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PartiesTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_and_suppliers_are_two_tables_with_the_same_columns(): void
    {
        $columns = ['id', 'code', 'name', 'kind', 'phone', 'email', 'address_line', 'city', 'governorate', 'country', 'tax_id', 'notes', 'is_active', 'created_at', 'updated_at'];

        $this->assertTrue(Schema::hasColumns('customers', $columns));
        $this->assertTrue(Schema::hasColumns('suppliers', $columns));
    }

    public function test_the_contacts_table_points_at_either_list(): void
    {
        $this->assertTrue(Schema::hasColumns('contacts', ['id', 'contactable_type', 'contactable_id', 'name', 'role', 'phone', 'email', 'is_active']));

        $columns = array_map(fn (array $index) => $index['columns'], Schema::getIndexes('contacts'));
        $this->assertContains(['contactable_type', 'contactable_id'], $columns);
    }

    public function test_a_code_is_unique_within_its_list_only(): void
    {
        Customer::factory()->create(['code' => 'X-00001']);
        Supplier::factory()->create(['code' => 'X-00001']);

        $this->assertSame(1, Customer::count());
        $this->assertSame(1, Supplier::count());

        $this->expectException(QueryException::class);

        Customer::factory()->create(['code' => 'X-00001']);
    }

    public function test_the_kind_is_stored_as_text_and_read_back_as_the_enum(): void
    {
        $customer = Customer::factory()->create(['kind' => PartyKind::Individual]);

        $this->assertSame('individual', DB::table('customers')->where('id', $customer->id)->value('kind'));
        $this->assertSame(PartyKind::Individual, $customer->fresh()->kind);
    }

    public function test_each_model_knows_its_type(): void
    {
        $this->assertSame(PartyType::Customer, Customer::factory()->create()->partyType());
        $this->assertSame(PartyType::Supplier, Supplier::factory()->create()->partyType());
    }

    public function test_the_optional_columns_can_be_empty(): void
    {
        $customer = Customer::factory()->create()->fresh();

        foreach (['phone', 'email', 'address_line', 'city', 'governorate', 'country', 'tax_id', 'notes'] as $column) {
            $this->assertNull($customer->$column, $column);
        }
    }

    public function test_a_customer_and_a_supplier_with_the_same_number_keep_their_own_contacts(): void
    {
        // The same number in both lists (set by hand: automatic numbers are not reset between tests).
        $customer = Customer::factory()->create(['id' => 500]);
        $supplier = Supplier::factory()->create(['id' => 500]);
        $this->assertSame($customer->id, $supplier->id);

        $customer->contacts()->create(['name' => 'Chez le client']);
        $supplier->contacts()->create(['name' => 'Chez le fournisseur']);

        $this->assertSame(['Chez le client'], $customer->contacts()->pluck('name')->all());
        $this->assertSame(['Chez le fournisseur'], $supplier->contacts()->pluck('name')->all());
        $this->assertSame(2, Contact::count());
    }

    public function test_a_contact_leads_back_to_its_party(): void
    {
        $supplier = Supplier::factory()->create();
        $contact = $supplier->contacts()->create(['name' => 'Salma']);

        $this->assertTrue($contact->fresh()->contactable->is($supplier));
    }
}
