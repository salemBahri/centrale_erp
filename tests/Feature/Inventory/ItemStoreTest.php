<?php

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\Items\ItemType;
use App\Domain\Shared\Permission;
use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;
use App\Models\Setting;
use App\Models\User;
use App\Support\Settings\DatabaseSettings;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\UnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ItemStoreTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->seed(SettingsSeeder::class);
        $this->seed(UnitsSeeder::class);
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'type' => 'fabric',
            'unit' => 'm',
            'names' => ['ar' => '', 'fr' => 'Velours', 'en' => ''],
            'can_be_purchased' => true,
            'can_be_sold' => false,
            'tracks_stock' => true,
            'sale_price' => '',
            'standard_cost' => '25.5',
        ], $override);
    }

    private function store(array $override = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)->postJson(route('inventory.items.store'), $this->payload($override));
    }

    public function test_the_form_offers_the_types_and_the_units_in_use(): void
    {
        UnitOfMeasure::where('code', 'kg')->first()->update(['is_active' => false]);

        $this->actingAs($this->admin)->get(route('inventory.items.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Inventory/Items/Create')
                ->has('types', 8)
                ->where('canViewCosts', true)
                ->where('units', fn ($units) => collect($units)->pluck('value')->contains('m')
                    && !collect($units)->pluck('value')->contains('kg')));
    }

    public function test_unit_labels_follow_the_language(): void
    {
        $this->withSession(['locale' => 'fr'])->actingAs($this->admin)->get(route('inventory.items.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('units', fn ($units) => collect($units)->firstWhere('value', 'ml')['label'] === 'ml - Mètre linéaire'));
    }

    public function test_the_form_is_closed_to_those_who_may_not_manage_items(): void
    {
        $this->actingAs(User::factory()->create())->get(route('inventory.items.create'))->assertForbidden();
    }

    public function test_an_administrator_creates_an_item_and_is_told_its_code(): void
    {
        $this->store()
            ->assertRedirect(route('inventory.items.index'))
            ->assertSessionHas('success', __('Item :code created.', ['code' => 'FAB-00001']));

        $item = Item::sole();

        $this->assertSame('FAB-00001', $item->code);
        $this->assertSame(ItemType::Fabric, $item->type);
        $this->assertSame('m', $item->unit->code);
        $this->assertSame(['fr' => 'Velours'], $item->names);
        $this->assertTrue($item->can_be_purchased);
        $this->assertFalse($item->can_be_sold);
        $this->assertTrue($item->tracks_stock);
        $this->assertTrue($item->is_active);
        $this->assertNull($item->sale_price);
        $this->assertSame('25.500', $item->standard_cost);
    }

    public function test_codes_follow_one_another(): void
    {
        $this->store();
        $this->store(['names' => ['fr' => 'Lin']]);
        $this->store(['type' => 'service', 'unit' => 'pce', 'names' => ['fr' => 'Livraison']]);

        $this->assertSame(['FAB-00001', 'FAB-00002', 'SRV-00001'], Item::orderBy('id')->pluck('code')->all());
    }

    public function test_the_unit_code_may_be_given_in_capitals_and_names_are_trimmed(): void
    {
        $this->store(['unit' => 'M', 'names' => ['fr' => '  Velours  ', 'ar' => ' مخمل ']])->assertRedirect();

        $item = Item::sole();

        $this->assertSame('m', $item->unit->code);
        $this->assertSame(['ar' => 'مخمل', 'fr' => 'Velours'], $item->names);
    }

    public function test_the_amounts_may_have_up_to_three_decimals(): void
    {
        foreach (['0', '12', '12.5', '12.500', '0.001'] as $amount) {
            $this->store(['sale_price' => $amount, 'standard_cost' => $amount])->assertRedirect();
        }

        $this->assertSame(5, Item::count());
    }

    public function test_the_standard_cost_is_ignored_for_those_who_may_not_see_costs(): void
    {
        Gate::define(Permission::COSTS_VIEW, fn () => false);

        $this->store(['standard_cost' => '99'])->assertRedirect();

        $this->assertNull(Item::sole()->standard_cost);
    }

    public function test_those_who_may_not_manage_items_are_refused(): void
    {
        $this->store(as: User::factory()->create())->assertForbidden();

        $this->assertSame(0, Item::count());
    }

    public function test_a_guest_cannot_create_an_item(): void
    {
        $this->postJson(route('inventory.items.store'), $this->payload())->assertUnauthorized();

        $this->assertSame(0, Item::count());
    }

    public function test_bad_entries_are_refused_field_by_field_and_use_no_code(): void
    {
        UnitOfMeasure::where('code', 'kg')->first()->update(['is_active' => false]);

        foreach ([
            ['type', ['type' => '']],
            ['type', ['type' => 'furniture']],
            ['unit', ['unit' => '']],
            ['unit', ['unit' => 'roll']],
            ['unit', ['unit' => 'kg']],
            ['names', ['names' => ['ar' => '', 'fr' => '', 'en' => '']]],
            ['names', ['names' => ['fr' => '   ']]],
            ['names.fr', ['names' => ['fr' => str_repeat('é', 151)]]],
            ['sale_price', ['sale_price' => 'abc']],
            ['sale_price', ['sale_price' => '1.2345']],
            ['sale_price', ['sale_price' => '-5']],
            ['standard_cost', ['standard_cost' => '-5']],
            ['standard_cost', ['standard_cost' => '1,5']],
            ['can_be_purchased', ['can_be_purchased' => null]],
            ['tracks_stock', ['tracks_stock' => null]],
        ] as [$field, $override]) {
            $this->store($override)->assertJsonValidationErrors($field);
        }

        $this->assertSame(0, Item::count());
        $this->assertSame(0, DB::table('number_sequences')->count());

        $this->store()->assertRedirect();
        $this->assertSame('FAB-00001', Item::sole()->code);
    }

    public function test_the_error_messages_are_in_the_language_of_the_person(): void
    {
        $this->withSession(['locale' => 'fr'])->actingAs($this->admin)
            ->postJson(route('inventory.items.store'), $this->payload(['names' => ['fr' => ''], 'sale_price' => 'abc', 'unit' => 'roll']))
            ->assertJsonValidationErrors(['names', 'sale_price', 'unit'])
            ->assertJsonPath('errors.names.0', 'Saisissez un nom dans au moins une langue.')
            ->assertJsonPath('errors.sale_price.0', 'Saisissez un montant en dinars avec 3 décimales au maximum.')
            ->assertJsonPath('errors.unit.0', "Choisissez une unité en cours d'utilisation.");
    }

    public function test_a_business_rule_that_refuses_is_shown_on_the_form(): void
    {
        Setting::where('key', 'item_code_prefix_fabric')->delete();
        app(DatabaseSettings::class)->forget();

        $this->store()->assertSessionHasErrors('form');

        $this->assertSame(0, Item::count());
    }
}
