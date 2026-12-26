<?php

namespace Tests\Feature\Core;

use App\Actions\Core\CreateParty;
use App\Actions\Core\PartyDetails;
use App\Actions\Core\UpdateParty;
use App\Domain\Core\Exceptions\InvalidParty;
use App\Domain\Core\Parties\PartyKind;
use App\Domain\Core\Parties\PartyType;
use App\Models\AuditLog;
use App\Models\Core\Customer;
use App\Models\Core\Supplier;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdatePartyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->seed(SettingsSeeder::class);

        $this->customer = app(CreateParty::class)->handle($this->admin, PartyType::Customer, new PartyDetails(
            name: 'Meubles Ben Ali',
            phone: '+216 74 222 333',
            city: 'Sfax',
        ));
    }

    private function update(PartyDetails $details, ?User $actor = null, $party = null)
    {
        return app(UpdateParty::class)->handle($actor ?? $this->admin, $party ?? $this->customer, $details);
    }

    public function test_it_changes_the_details(): void
    {
        $this->update(new PartyDetails(
            name: ' Ben Ali Meubles ',
            kind: PartyKind::Individual,
            phone: null,
            email: 'Contact@BenAli.tn',
            city: 'Tunis',
            taxId: '1234567/a/m/000',
            isActive: true,
        ));

        $saved = $this->customer->fresh();

        $this->assertSame('Ben Ali Meubles', $saved->name);
        $this->assertSame(PartyKind::Individual, $saved->kind);
        $this->assertNull($saved->phone);
        $this->assertSame('contact@benali.tn', $saved->email);
        $this->assertSame('Tunis', $saved->city);
        $this->assertSame('1234567/A/M/000', $saved->tax_id);
    }

    public function test_the_code_stays_as_it_was(): void
    {
        $this->update(new PartyDetails('Autre nom'));

        $this->assertSame('CLI-00001', $this->customer->fresh()->code);
    }

    public function test_a_party_can_be_deactivated_and_brought_back_but_never_deleted(): void
    {
        $same = ['name' => 'Meubles Ben Ali', 'phone' => '+216 74 222 333', 'city' => 'Sfax'];

        $this->update(new PartyDetails(...$same, isActive: false));
        $this->assertFalse($this->customer->fresh()->is_active);

        $this->update(new PartyDetails(...$same, isActive: true));
        $this->assertTrue($this->customer->fresh()->is_active);

        $this->assertSame(1, Customer::count());
    }

    public function test_a_supplier_is_updated_the_same_way(): void
    {
        $supplier = app(CreateParty::class)->handle($this->admin, PartyType::Supplier, new PartyDetails('Tissus'));

        $this->update(new PartyDetails('Tissus du Sahel'), party: $supplier);

        $this->assertSame('Tissus du Sahel', Supplier::find($supplier->id)->name);
        $this->assertSame('FOU-00001', Supplier::find($supplier->id)->code);
    }

    public function test_the_audit_trail_shows_only_what_changed(): void
    {
        $this->update(new PartyDetails(name: 'Meubles Ben Ali', phone: '+216 74 222 333', city: 'Sfax', email: 'a@b.tn'));

        $log = AuditLog::forSubject($this->customer)->where('event', 'updated')->sole();

        $this->assertSame(['email' => null], $log->old_values);
        $this->assertSame(['email' => 'a@b.tn'], $log->new_values);
    }

    public function test_saving_without_a_change_leaves_no_trace(): void
    {
        $this->update(new PartyDetails(name: 'Meubles Ben Ali', phone: '+216 74 222 333', city: 'Sfax'));

        $this->assertSame(0, AuditLog::forSubject($this->customer)->where('event', 'updated')->count());
    }

    public function test_anyone_but_the_administrator_is_refused_and_nothing_changes(): void
    {
        try {
            $this->update(new PartyDetails('Hacked'), User::factory()->create());
            $this->fail('Expected a refusal.');
        } catch (AuthorizationException) {
            $this->assertSame('Meubles Ben Ali', $this->customer->fresh()->name);
        }
    }

    public function test_an_invalid_entry_is_refused_and_nothing_changes(): void
    {
        foreach ([new PartyDetails(''), new PartyDetails('X', email: 'nope'), new PartyDetails('X', phone: 'abc')] as $bad) {
            try {
                $this->update($bad);
                $this->fail('Expected a refusal.');
            } catch (InvalidParty) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame('Meubles Ben Ali', $this->customer->fresh()->name);
        $this->assertSame('Sfax', $this->customer->fresh()->city);
    }
}
