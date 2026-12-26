<?php

namespace Tests\Feature\Core;

use App\Actions\Core\CreateParty;
use App\Actions\Core\PartyDetails;
use App\Actions\Settings\ChangeSetting;
use App\Domain\Core\Exceptions\InvalidParty;
use App\Domain\Core\Parties\PartyKind;
use App\Domain\Core\Parties\PartyType;
use App\Domain\Shared\Exceptions\InvalidSettingValue;
use App\Domain\Shared\Permission;
use App\Models\AuditLog;
use App\Models\Core\Customer;
use App\Models\Core\Party;
use App\Models\Core\Supplier;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CreatePartyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->seed(SettingsSeeder::class);
    }

    private function create(PartyType $type = PartyType::Customer, ?PartyDetails $details = null, ?User $actor = null): Party
    {
        return app(CreateParty::class)->handle($actor ?? $this->admin, $type, $details ?? new PartyDetails('Meubles Ben Ali'));
    }

    private function setting(string $key, string $value): void
    {
        app(ChangeSetting::class)->handle($this->admin, $key, $value);
    }

    public function test_a_customer_gets_the_first_customer_code_and_a_supplier_the_first_supplier_code(): void
    {
        $customer = $this->create(PartyType::Customer);
        $supplier = $this->create(PartyType::Supplier);

        $this->assertInstanceOf(Customer::class, $customer);
        $this->assertInstanceOf(Supplier::class, $supplier);
        $this->assertSame('CLI-00001', $customer->code);
        $this->assertSame('FOU-00001', $supplier->code);
    }

    public function test_each_list_counts_on_its_own(): void
    {
        $this->assertSame('CLI-00001', $this->create(PartyType::Customer)->code);
        $this->assertSame('CLI-00002', $this->create(PartyType::Customer)->code);
        $this->assertSame('FOU-00001', $this->create(PartyType::Supplier)->code);
        $this->assertSame('CLI-00003', $this->create(PartyType::Customer)->code);
    }

    public function test_the_details_are_saved_cleaned(): void
    {
        $party = $this->create(PartyType::Supplier, new PartyDetails(
            name: '  Tissus du Sahel ',
            kind: PartyKind::Company,
            phone: ' +216 73 111 222 ',
            email: ' Achats@Sahel.TN ',
            addressLine: ' Zone industrielle ',
            city: ' Sousse ',
            governorate: ' Sousse ',
            country: ' tn ',
            taxId: ' 7654321 / b / m / 000 ',
            notes: ' Livraison le jeudi ',
        ));

        $saved = Supplier::find($party->id);

        $this->assertSame('Tissus du Sahel', $saved->name);
        $this->assertSame(PartyKind::Company, $saved->kind);
        $this->assertSame('+216 73 111 222', $saved->phone);
        $this->assertSame('achats@sahel.tn', $saved->email);
        $this->assertSame('Zone industrielle', $saved->address_line);
        $this->assertSame('TN', $saved->country);
        $this->assertSame('7654321/B/M/000', $saved->tax_id);
        $this->assertSame('Livraison le jeudi', $saved->notes);
        $this->assertTrue($saved->is_active);
    }

    public function test_a_private_person_can_be_a_customer(): void
    {
        $party = $this->create(PartyType::Customer, new PartyDetails('Amel Trabelsi', PartyKind::Individual));

        $this->assertSame(PartyKind::Individual, $party->fresh()->kind);
    }

    public function test_two_parties_may_have_the_same_name(): void
    {
        $this->create(PartyType::Customer, new PartyDetails('Ben Ali'));
        $this->create(PartyType::Customer, new PartyDetails('Ben Ali'));

        $this->assertSame(2, Customer::where('name', 'Ben Ali')->count());
    }

    public function test_the_prefix_and_the_width_come_from_the_settings(): void
    {
        $this->setting('customer_code_prefix', 'cl');
        $this->setting('party_code_width', '6');

        $this->assertSame('CL-000001', $this->create(PartyType::Customer)->code);
        $this->assertSame('FOU-000001', $this->create(PartyType::Supplier)->code);
    }

    public function test_two_lists_with_the_same_prefix_share_one_counter(): void
    {
        $this->setting('supplier_code_prefix', 'CLI');

        $this->assertSame('CLI-00001', $this->create(PartyType::Customer)->code);
        $this->assertSame('CLI-00002', $this->create(PartyType::Supplier)->code);
        $this->assertSame('CLI-00003', $this->create(PartyType::Customer)->code);
    }

    public function test_the_settings_refuse_a_bad_prefix_or_width(): void
    {
        foreach ([['customer_code_prefix', 'C L I'], ['supplier_code_prefix', 'TOOLONGPREFIX'], ['party_code_width', '2'], ['party_code_width', '9']] as [$key, $value]) {
            try {
                $this->setting($key, $value);
                $this->fail("Expected '{$value}' to be refused for {$key}.");
            } catch (InvalidSettingValue) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_anyone_but_the_administrator_is_refused_and_no_number_is_used(): void
    {
        $other = User::factory()->create();

        foreach (PartyType::cases() as $type) {
            try {
                $this->create($type, null, $other);
                $this->fail('Expected a refusal.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Customer::count() + Supplier::count());
        $this->assertSame(0, DB::table('number_sequences')->count());
    }

    public function test_the_permissions_are_held_by_the_administrator_only(): void
    {
        $other = User::factory()->create();

        foreach ([Permission::CUSTOMERS_MANAGE, Permission::SUPPLIERS_MANAGE] as $permission) {
            $this->assertTrue(Gate::forUser($this->admin)->allows($permission), $permission);
            $this->assertFalse(Gate::forUser($other)->allows($permission), $permission);
        }
    }

    public function test_an_entry_that_is_refused_never_uses_up_a_code(): void
    {
        foreach ([
            new PartyDetails(''),
            new PartyDetails('Ben Ali', email: 'not-an-email'),
            new PartyDetails('Ben Ali', phone: 'abc'),
            new PartyDetails('Ben Ali', country: 'TUN'),
            new PartyDetails('Ben Ali', taxId: '#'),
        ] as $bad) {
            try {
                $this->create(PartyType::Customer, $bad);
                $this->fail('Expected a refusal.');
            } catch (InvalidParty) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Customer::count());
        $this->assertSame(0, DB::table('number_sequences')->count());
        $this->assertSame('CLI-00001', $this->create()->code);
    }

    public function test_the_creation_is_audited_with_who_did_it(): void
    {
        $this->actingAs($this->admin);

        $customer = $this->create();

        $log = AuditLog::forSubject($customer)->where('event', 'created')->sole();

        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('CLI-00001', $log->new_values['code']);
        $this->assertSame('Meubles Ben Ali', $log->new_values['name']);
    }
}
