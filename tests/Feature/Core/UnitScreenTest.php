<?php

namespace Tests\Feature\Core;

use App\Actions\Core\CreateUnit;
use App\Actions\Core\UnitDetails;
use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;
use App\Models\User;
use Database\Seeders\UnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UnitScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->member = User::factory()->create();
        $this->seed(UnitsSeeder::class);
    }

    private function unit(string $code): UnitOfMeasure
    {
        return UnitOfMeasure::where('code', $code)->sole();
    }

    private function index(array $query = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)->get(route('inventory.units.index', $query));
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'code' => 'yd',
            'category' => 'length',
            'factor_to_base' => '0.9144',
            'symbol' => 'yd',
            'names' => ['ar' => 'ياردة', 'fr' => 'Yard', 'en' => ''],
        ], $override);
    }

    private function editPayload(array $override = []): array
    {
        return array_merge([
            'factor_to_base' => null,
            'symbol' => 'yd',
            'names' => ['ar' => 'ياردة', 'fr' => 'Yard', 'en' => ''],
            'is_active' => true,
        ], $override);
    }

    private function yard(): UnitOfMeasure
    {
        return app(CreateUnit::class)->handle($this->admin, new UnitDetails('yd', 'length', '0.9144', ['fr' => 'Yard', 'ar' => 'ياردة'], 'yd'));
    }

    // ---------------------------------------------------------------- list

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('inventory.units.index'))->assertRedirect(route('login'));
    }

    public function test_any_signed_in_user_can_look_at_the_units(): void
    {
        $this->index(as: $this->member)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Inventory/Units/Index')
            ->has('units', 10)
            ->where('can.manage', false));

        $this->index()->assertInertia(fn (Assert $page) => $page->where('can.manage', true));
    }

    public function test_a_row_carries_what_the_list_shows(): void
    {
        $this->index(['category' => 'length'])->assertInertia(fn (Assert $page) => $page
            ->has('units.0', fn (Assert $row) => $row
                ->where('code', 'm')
                ->where('symbol', 'm')
                ->where('category', 'length')
                ->where('factor_to_base', '1')
                ->where('is_base', true)
                ->where('is_active', true)
                ->where('used_by', 0)
                ->has('name')
                ->etc())
            ->has('units.2', fn (Assert $row) => $row->where('code', 'cm')->where('factor_to_base', '0.01')->where('is_base', false)->etc()));
    }

    public function test_the_base_unit_of_each_category_comes_first(): void
    {
        $response = $this->index();

        $units = Assert::fromTestResponse($response)->toArray()['props']['units'];
        $firstOfEach = [];

        foreach ($units as $unit) {
            $firstOfEach[$unit['category']] ??= $unit;
        }

        foreach ($firstOfEach as $category => $unit) {
            $this->assertTrue($unit['is_base'], $category);
        }
    }

    public function test_the_name_follows_the_language_of_the_session(): void
    {
        $this->withSession(['locale' => 'ar'])->actingAs($this->admin)->get(route('inventory.units.index', ['search' => 'm3']))
            ->assertInertia(fn (Assert $page) => $page->where('units.0.name', 'متر مكعب'));
    }

    public function test_it_counts_the_items_that_use_a_unit(): void
    {
        Item::factory()->count(2)->create();

        $this->index(['search' => 'pce'])->assertInertia(fn (Assert $page) => $page
            ->where('units.0.code', 'pce')->where('units.0.used_by', 2));
    }

    public function test_inactive_units_are_hidden_unless_asked_for(): void
    {
        $this->unit('mm')->update(['is_active' => false]);

        $this->index()->assertInertia(fn (Assert $page) => $page->has('units', 9));
        $this->index(['show_inactive' => 1])->assertInertia(fn (Assert $page) => $page->has('units', 10)->where('filters.show_inactive', true));
    }

    public function test_it_filters_by_category_and_ignores_a_category_that_does_not_exist(): void
    {
        $this->index(['category' => 'length'])->assertInertia(fn (Assert $page) => $page->has('units', 4)->where('filters.category', 'length'));
        $this->index(['category' => 'weight'])->assertInertia(fn (Assert $page) => $page->has('units', 10)->where('filters.category', ''));
    }

    public function test_the_search_finds_a_code_a_symbol_or_a_name_in_any_language(): void
    {
        $codes = fn (string $term) => collect(Assert::fromTestResponse($this->index(['search' => $term]))->toArray()['props']['units'])
            ->pluck('code')->all();

        $this->assertSame(['m2'], $codes('m²'));
        $this->assertSame(['m2'], $codes('M2'));
        $this->assertSame(['ml'], $codes('LINÉAIRE'));
        $this->assertSame(['kg'], $codes('كيلو'));
        $this->assertContains('mm', $codes('millim'));
        $this->assertSame([], $codes('nothing like this'));
    }

    public function test_the_list_offers_the_categories_with_the_symbol_of_their_base_unit(): void
    {
        $this->index()->assertInertia(fn (Assert $page) => $page
            ->has('categories', 5)
            ->where('categories', fn ($categories) => collect($categories)->firstWhere('value', 'length')['base'] === 'm'
                && collect($categories)->firstWhere('value', 'mass')['base'] === 'kg'));
    }

    // ------------------------------------------------------------- create

    public function test_the_form_is_closed_to_those_who_may_not_manage_units(): void
    {
        $this->actingAs($this->member)->get(route('inventory.units.create'))->assertForbidden();
    }

    public function test_the_form_offers_the_categories(): void
    {
        $this->actingAs($this->admin)->get(route('inventory.units.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Inventory/Units/Create')->has('categories', 5));
    }

    public function test_an_administrator_adds_a_unit_and_is_told_so(): void
    {
        $this->actingAs($this->admin)->postJson(route('inventory.units.store'), $this->payload())
            ->assertRedirect(route('inventory.units.index'))
            ->assertSessionHas('success', __('Unit :code created.', ['code' => 'yd']));

        $unit = $this->unit('yd');

        $this->assertSame('length', $unit->category);
        $this->assertSame('0.91440000', $unit->factor_to_base);
        $this->assertFalse($unit->isBase());
        $this->assertSame(['ar' => 'ياردة', 'fr' => 'Yard'], $unit->names);
    }

    public function test_a_code_in_capitals_is_accepted_and_stored_in_lower_case(): void
    {
        $this->actingAs($this->admin)->postJson(route('inventory.units.store'), $this->payload(['code' => 'YD']))->assertRedirect();

        $this->assertSame('yd', UnitOfMeasure::latest('id')->first()->code);
    }

    public function test_those_who_may_not_manage_units_cannot_add_one(): void
    {
        $this->actingAs($this->member)->postJson(route('inventory.units.store'), $this->payload())->assertForbidden();

        $this->assertSame(10, UnitOfMeasure::count());
    }

    public function test_a_guest_cannot_add_a_unit(): void
    {
        $this->postJson(route('inventory.units.store'), $this->payload())->assertUnauthorized();
    }

    public function test_bad_entries_are_refused_field_by_field(): void
    {
        foreach ([
            ['code', ['code' => '']],
            ['code', ['code' => 'bad code!']],
            ['code', ['code' => str_repeat('a', 17)]],
            ['code', ['code' => 'cm']],
            ['code', ['code' => 'CM']],
            ['category', ['category' => '']],
            ['category', ['category' => 'weight']],
            ['factor_to_base', ['factor_to_base' => '']],
            ['factor_to_base', ['factor_to_base' => '0']],
            ['factor_to_base', ['factor_to_base' => '0.0']],
            ['factor_to_base', ['factor_to_base' => '-1']],
            ['factor_to_base', ['factor_to_base' => 'abc']],
            ['factor_to_base', ['factor_to_base' => '1.123456789']],
            ['symbol', ['symbol' => '']],
            ['symbol', ['symbol' => 'y d']],
            ['symbol', ['symbol' => str_repeat('x', 17)]],
            ['names', ['names' => ['ar' => '', 'fr' => '', 'en' => '']]],
            ['names.fr', ['names' => ['fr' => str_repeat('é', 101)]]],
        ] as [$field, $override]) {
            $this->actingAs($this->admin)->postJson(route('inventory.units.store'), $this->payload($override))
                ->assertJsonValidationErrors($field);
        }

        $this->assertSame(10, UnitOfMeasure::count());
    }

    public function test_amounts_with_up_to_eight_decimals_are_accepted(): void
    {
        foreach (['1', '0.5', '0.00000001', '12.5', '1000'] as $i => $factor) {
            $this->actingAs($this->admin)->postJson(route('inventory.units.store'), $this->payload([
                'code' => "u{$i}",
                'factor_to_base' => $factor,
            ]))->assertRedirect();
        }

        $this->assertSame(15, UnitOfMeasure::count());
    }

    public function test_the_error_messages_are_in_the_language_of_the_person(): void
    {
        $this->withSession(['locale' => 'fr'])->actingAs($this->admin)
            ->postJson(route('inventory.units.store'), $this->payload(['code' => 'cm', 'factor_to_base' => 'abc', 'symbol' => '', 'category' => '']))
            ->assertJsonPath('errors.code.0', 'Ce code est déjà utilisé.')
            ->assertJsonPath('errors.factor_to_base.0', 'Saisissez un nombre positif avec 8 décimales au maximum.')
            ->assertJsonPath('errors.symbol.0', 'Saisissez un symbole de 16 caractères au maximum, sans espaces.')
            ->assertJsonPath('errors.category.0', 'Choisissez une catégorie.');
    }

    // --------------------------------------------------------------- edit

    public function test_the_edit_page_is_closed_to_those_who_may_not_manage_units(): void
    {
        $this->actingAs($this->member)->get(route('inventory.units.edit', $this->unit('cm')))->assertForbidden();
    }

    public function test_a_unit_that_does_not_exist_is_not_found(): void
    {
        $this->actingAs($this->admin)->get(route('inventory.units.edit', 999999))->assertNotFound();
    }

    public function test_the_edit_page_says_whether_the_factor_can_still_change(): void
    {
        $yard = $this->yard();

        $edit = fn (UnitOfMeasure $unit) => Assert::fromTestResponse($this->actingAs($this->admin)->get(route('inventory.units.edit', $unit)))
            ->toArray()['props']['unit'];

        $free = $edit($yard);
        $this->assertSame('yd', $free['code']);
        $this->assertSame('0.9144', $free['factor_to_base']);
        $this->assertFalse($free['factor_locked']);
        $this->assertSame(['ar' => 'ياردة', 'fr' => 'Yard', 'en' => ''], $free['names']);

        $this->assertTrue($edit($this->unit('m'))['factor_locked']);
        $this->assertTrue($edit($this->unit('m'))['is_base']);

        Item::factory()->create(['unit_id' => $yard->id]);
        $used = $edit($yard);
        $this->assertTrue($used['factor_locked']);
        $this->assertSame(1, $used['used_by']);
    }

    // ------------------------------------------------------------- update

    public function test_it_saves_the_changes_and_says_so(): void
    {
        $yard = $this->yard();

        $this->actingAs($this->admin)->putJson(route('inventory.units.update', $yard), $this->editPayload([
            'symbol' => 'yrd',
            'names' => ['ar' => '', 'fr' => 'Yard anglais', 'en' => 'English yard'],
            'factor_to_base' => '0.91',
        ]))
            ->assertRedirect(route('inventory.units.index'))
            ->assertSessionHas('success', __('Unit :code saved.', ['code' => 'yd']));

        $saved = $yard->fresh();

        $this->assertSame('yrd', $saved->symbol);
        $this->assertSame(['en' => 'English yard', 'fr' => 'Yard anglais'], $saved->names);
        $this->assertSame('0.91000000', $saved->factor_to_base);
    }

    public function test_without_a_factor_the_factor_stays(): void
    {
        $yard = $this->yard();

        $this->actingAs($this->admin)->putJson(route('inventory.units.update', $yard), $this->editPayload())->assertRedirect();

        $this->assertSame('0.91440000', $yard->fresh()->factor_to_base);
    }

    public function test_the_code_and_the_category_cannot_be_changed_from_the_form(): void
    {
        $yard = $this->yard();

        $this->actingAs($this->admin)->putJson(route('inventory.units.update', $yard), $this->editPayload(['code' => 'hack', 'category' => 'mass']))
            ->assertRedirect();

        $this->assertSame('yd', $yard->fresh()->code);
        $this->assertSame('length', $yard->fresh()->category);
    }

    public function test_a_unit_is_switched_off_from_its_page(): void
    {
        $yard = $this->yard();

        $this->actingAs($this->admin)->putJson(route('inventory.units.update', $yard), $this->editPayload(['is_active' => false]))->assertRedirect();

        $this->assertFalse($yard->fresh()->is_active);
    }

    public function test_a_refusal_by_a_business_rule_is_shown_on_the_form_in_the_language_of_the_person(): void
    {
        $yard = $this->yard();
        Item::factory()->create(['unit_id' => $yard->id]);

        $this->withSession(['locale' => 'fr'])->actingAs($this->admin)
            ->putJson(route('inventory.units.update', $yard), $this->editPayload(['factor_to_base' => '0.91']))
            ->assertSessionHasErrors(['form' => 'Le facteur ne peut plus être modifié car 1 article(s) utilisent déjà cette unité.']);

        $this->assertSame('0.91440000', $yard->fresh()->factor_to_base);
    }

    public function test_a_base_unit_keeps_its_factor_and_stays_on(): void
    {
        $meter = $this->unit('m');
        $names = ['ar' => 'متر', 'fr' => 'Mètre', 'en' => 'Metre'];

        $this->actingAs($this->admin)->putJson(route('inventory.units.update', $meter), $this->editPayload(['symbol' => 'm', 'names' => $names, 'factor_to_base' => '2']))
            ->assertSessionHasErrors('form');
        $this->assertSame('1.00000000', $meter->fresh()->factor_to_base);

        $this->actingAs($this->admin)->putJson(route('inventory.units.update', $meter), $this->editPayload(['symbol' => 'm', 'names' => $names, 'is_active' => false]))
            ->assertSessionHasErrors('form');
        $this->assertTrue($meter->fresh()->is_active);
    }

    public function test_bad_entries_are_refused_and_nothing_changes(): void
    {
        $yard = $this->yard();

        foreach ([
            ['names', ['names' => ['ar' => '', 'fr' => '', 'en' => '']]],
            ['symbol', ['symbol' => '']],
            ['symbol', ['symbol' => 'y d']],
            ['factor_to_base', ['factor_to_base' => '0']],
            ['factor_to_base', ['factor_to_base' => 'abc']],
            ['is_active', ['is_active' => null]],
        ] as [$field, $override]) {
            $this->actingAs($this->admin)->putJson(route('inventory.units.update', $yard), $this->editPayload($override))
                ->assertJsonValidationErrors($field);
        }

        $this->assertSame('yd', $yard->fresh()->symbol);
        $this->assertSame('0.91440000', $yard->fresh()->factor_to_base);
    }

    public function test_those_who_may_not_manage_units_cannot_change_one(): void
    {
        $yard = $this->yard();

        $this->actingAs($this->member)->putJson(route('inventory.units.update', $yard), $this->editPayload(['symbol' => 'hack']))->assertForbidden();

        $this->assertSame('yd', $yard->fresh()->symbol);
    }

    public function test_a_guest_cannot_change_a_unit(): void
    {
        $this->putJson(route('inventory.units.update', $this->yard()), $this->editPayload())->assertUnauthorized();
    }
}
