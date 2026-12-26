<?php

namespace Tests\Feature\Core;

use App\Actions\Core\AddContact;
use App\Actions\Core\ContactDetails;
use App\Actions\Core\UpdateContact;
use App\Domain\Core\Exceptions\InvalidParty;
use App\Models\AuditLog;
use App\Models\Core\Contact;
use App\Models\Core\Customer;
use App\Models\Core\Supplier;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
    }

    private function add($party, ContactDetails $details, ?User $actor = null): Contact
    {
        return app(AddContact::class)->handle($actor ?? $this->admin, $party, $details);
    }

    public function test_a_contact_is_added_to_a_customer_with_clean_details(): void
    {
        $customer = Customer::factory()->create();

        $contact = $this->add($customer, new ContactDetails(' Salma ', ' Achats ', ' +216 71 000 111 ', ' S@Ben.TN '));

        $saved = Contact::find($contact->id);

        $this->assertSame('Salma', $saved->name);
        $this->assertSame('Achats', $saved->role);
        $this->assertSame('+216 71 000 111', $saved->phone);
        $this->assertSame('s@ben.tn', $saved->email);
        $this->assertTrue($saved->is_active);
        $this->assertTrue($saved->contactable->is($customer));
        $this->assertSame([$saved->id], $customer->contacts()->pluck('id')->all());
    }

    public function test_a_contact_can_be_added_to_a_supplier_too(): void
    {
        $supplier = Supplier::factory()->create();

        $contact = $this->add($supplier, new ContactDetails('Karim'));

        $this->assertTrue($contact->fresh()->contactable->is($supplier));
        $this->assertSame(0, Customer::count());
    }

    public function test_only_a_name_is_needed(): void
    {
        $contact = $this->add(Customer::factory()->create(), new ContactDetails('Salma'))->fresh();

        $this->assertNull($contact->role);
        $this->assertNull($contact->phone);
        $this->assertNull($contact->email);
    }

    public function test_a_contact_is_changed_and_switched_off_when_the_person_leaves(): void
    {
        $customer = Customer::factory()->create();
        $contact = $this->add($customer, new ContactDetails('Salma', 'Achats'));

        app(UpdateContact::class)->handle($this->admin, $contact, new ContactDetails('Salma B.', 'Direction', null, 'salma@ben.tn', false));

        $saved = $contact->fresh();

        $this->assertSame('Salma B.', $saved->name);
        $this->assertSame('Direction', $saved->role);
        $this->assertSame('salma@ben.tn', $saved->email);
        $this->assertFalse($saved->is_active);
        $this->assertTrue($saved->contactable->is($customer));
        $this->assertSame(1, Contact::count());
    }

    public function test_anyone_but_the_administrator_is_refused(): void
    {
        $customer = Customer::factory()->create();
        $contact = $this->add($customer, new ContactDetails('Salma'));
        $other = User::factory()->create();

        try {
            $this->add($customer, new ContactDetails('Intruder'), $other);
            $this->fail('Expected a refusal.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        try {
            app(UpdateContact::class)->handle($other, $contact, new ContactDetails('Hacked'));
            $this->fail('Expected a refusal.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(1, Contact::count());
        $this->assertSame('Salma', $contact->fresh()->name);
    }

    public function test_invalid_details_are_refused(): void
    {
        $customer = Customer::factory()->create();

        foreach ([new ContactDetails(''), new ContactDetails('S', email: 'nope'), new ContactDetails('S', phone: 'abc'), new ContactDetails('S', role: str_repeat('x', 101))] as $bad) {
            try {
                $this->add($customer, $bad);
                $this->fail('Expected a refusal.');
            } catch (InvalidParty) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Contact::count());
    }

    public function test_adding_and_changing_a_contact_are_audited(): void
    {
        $this->actingAs($this->admin);
        $contact = $this->add(Customer::factory()->create(), new ContactDetails('Salma', 'Achats'));

        $created = AuditLog::forSubject($contact)->where('event', 'created')->sole();
        $this->assertSame($this->admin->id, $created->user_id);
        $this->assertSame('Salma', $created->new_values['name']);

        app(UpdateContact::class)->handle($this->admin, $contact, new ContactDetails('Salma', 'Direction'));

        $updated = AuditLog::forSubject($contact)->where('event', 'updated')->sole();
        $this->assertSame(['role' => 'Achats'], $updated->old_values);
        $this->assertSame(['role' => 'Direction'], $updated->new_values);
    }
}
