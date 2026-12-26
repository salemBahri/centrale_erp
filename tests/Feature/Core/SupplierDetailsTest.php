<?php

namespace Tests\Feature\Core;

use App\Models\Core\Customer;
use App\Models\Core\Supplier;
use App\Models\Core\SupplierRating;
use App\Models\User;
use App\Support\Access\RoleMatrix;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SupplierDetailsTest extends TestCase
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

    private function payload(array $override = []): array
    {
        return array_merge(['name' => 'Metal Tunisie', 'kind' => 'company', 'payment_terms' => ' 30 days end of month '], $override);
    }

    private function supplier(array $override = []): Supplier
    {
        return Supplier::factory()->create(array_merge(['name' => 'Metal Tunisie'], $override));
    }

    // ---------------------------------------------------- payment terms

    public function test_the_payment_terms_are_saved_clean_and_changed(): void
    {
        $this->actingAs($this->admin)->postJson(route('suppliers.store'), $this->payload())->assertRedirect();

        $supplier = Supplier::sole();
        $this->assertSame('30 days end of month', $supplier->payment_terms);

        $this->actingAs($this->admin)->putJson(route('suppliers.update', $supplier->id), $this->payload(['payment_terms' => '60 days', 'is_active' => true]))
            ->assertRedirect(route('suppliers.index'));

        $this->assertSame('60 days', $supplier->fresh()->payment_terms);

        $this->actingAs($this->admin)->putJson(route('suppliers.update', $supplier->id), $this->payload(['payment_terms' => '', 'is_active' => true]))->assertRedirect();

        $this->assertNull($supplier->fresh()->payment_terms);
    }

    public function test_payment_terms_that_are_too_long_are_refused(): void
    {
        $this->actingAs($this->admin)->postJson(route('suppliers.store'), $this->payload(['payment_terms' => str_repeat('x', 151)]))
            ->assertJsonValidationErrors('payment_terms');

        $this->assertSame(0, Supplier::count());
    }

    public function test_a_customer_has_no_payment_terms(): void
    {
        $this->actingAs($this->admin)->postJson(route('customers.store'), $this->payload(['payment_terms' => str_repeat('x', 300)]))->assertRedirect();

        $customer = Customer::sole();

        $this->actingAs($this->admin)->get(route('customers.edit', $customer->id))->assertInertia(fn (Assert $page) => $page
            ->where('party.payment_terms', null)->where('rating', null)->where('ratings', []));
    }

    public function test_the_edit_page_carries_the_terms_and_the_rating_of_a_supplier(): void
    {
        $supplier = $this->supplier(['payment_terms' => 'Cash']);

        $this->actingAs($this->admin)->get(route('suppliers.edit', $supplier->id))->assertInertia(fn (Assert $page) => $page
            ->where('party.payment_terms', 'Cash')->where('rating', null)->where('ratings', []));
    }

    // ----------------------------------------------------------- ratings

    public function test_a_rating_keeps_who_gave_it_and_when(): void
    {
        $supplier = $this->supplier();

        $this->actingAs($this->admin)->postJson(route('suppliers.ratings.store', $supplier->id), ['stars' => 4, 'note' => ' Fast delivery '])
            ->assertRedirect()->assertSessionHas('success', __('Rating saved.'));

        $rating = SupplierRating::sole();

        $this->assertSame($supplier->id, $rating->supplier_id);
        $this->assertSame(4, $rating->stars);
        $this->assertSame('Fast delivery', $rating->note);
        $this->assertSame($this->admin->id, $rating->rated_by);
        $this->assertNotNull($rating->created_at);
    }

    public function test_the_latest_rating_is_the_current_one_and_the_history_is_kept(): void
    {
        $supplier = $this->supplier();

        $this->actingAs($this->admin)->postJson(route('suppliers.ratings.store', $supplier->id), ['stars' => 4])->assertRedirect();
        $this->actingAs($this->admin)->postJson(route('suppliers.ratings.store', $supplier->id), ['stars' => 2, 'note' => 'Late twice'])->assertRedirect();

        $this->assertSame(2, SupplierRating::count());

        $this->actingAs($this->admin)->get(route('suppliers.edit', $supplier->id))->assertInertia(fn (Assert $page) => $page
            ->where('rating.stars', 2)->where('rating.note', 'Late twice')->where('rating.rated_by_name', $this->admin->name)
            ->has('ratings', 2)->where('ratings.0.stars', 2)->where('ratings.1.stars', 4));
    }

    public function test_the_ratings_of_one_supplier_are_not_shown_on_another(): void
    {
        $rated = $this->supplier();
        $other = $this->supplier(['name' => 'Other']);

        $this->actingAs($this->admin)->postJson(route('suppliers.ratings.store', $rated->id), ['stars' => 5])->assertRedirect();

        $this->actingAs($this->admin)->get(route('suppliers.edit', $other->id))->assertInertia(fn (Assert $page) => $page
            ->where('rating', null)->where('ratings', []));
    }

    public function test_a_rating_is_from_one_to_five_stars(): void
    {
        $supplier = $this->supplier();

        foreach ([[], ['stars' => 0], ['stars' => 6], ['stars' => 'abc'], ['stars' => 2.5], ['stars' => null]] as $payload) {
            $this->actingAs($this->admin)->postJson(route('suppliers.ratings.store', $supplier->id), $payload)->assertJsonValidationErrors('stars');
        }

        $this->actingAs($this->admin)->postJson(route('suppliers.ratings.store', $supplier->id), ['stars' => 3, 'note' => str_repeat('x', 256)])
            ->assertJsonValidationErrors('note');

        $this->assertSame(0, SupplierRating::count());
    }

    public function test_only_those_who_manage_suppliers_may_rate(): void
    {
        $supplier = $this->supplier();

        $this->postJson(route('suppliers.ratings.store', $supplier->id), ['stars' => 3])->assertUnauthorized();
        $this->actingAs($this->member)->postJson(route('suppliers.ratings.store', $supplier->id), ['stars' => 3])->assertForbidden();

        $this->assertSame(0, SupplierRating::count());
    }

    public function test_a_customer_cannot_be_rated(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin)->postJson(route('suppliers.ratings.store', $customer->id), ['stars' => 3])->assertNotFound();

        $this->assertSame(0, SupplierRating::count());
    }
}
