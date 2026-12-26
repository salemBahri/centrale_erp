<?php

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Models\Inventory\Warehouse;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\WarehousesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WarehouseScreenTest extends TestCase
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
        $this->seed(SettingsSeeder::class);
        $this->seed(WarehousesSeeder::class);
    }

    private function index(array $query = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)->get(route('inventory.warehouses.index', $query));
    }

    private function main(): Warehouse
    {
        return Warehouse::where('code', 'MAIN')->sole();
    }

    private function editPayload(array $override = []): array
    {
        return array_merge(['name' => 'Dépôt un', 'is_active' => true], $override);
    }

    // ---------------------------------------------------------------- list

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('inventory.warehouses.index'))->assertRedirect(route('login'));
    }

    public function test_any_signed_in_user_can_look_at_the_warehouses(): void
    {
        $this->index(as: $this->member)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Inventory/Warehouses/Index')
            ->has('warehouses', 1)
            ->where('can.manage', false));

        $this->index()->assertInertia(fn (Assert $page) => $page->where('can.manage', true));
    }

    public function test_a_row_carries_what_the_list_shows_and_marks_the_default(): void
    {
        Warehouse::factory()->create(['code' => 'DEPO2', 'name' => 'Dépôt deux', 'kind' => WarehouseKind::Quarantine]);

        $this->index()->assertInertia(fn (Assert $page) => $page
            ->has('warehouses', 2)
            ->has('warehouses.0', fn (Assert $row) => $row
                ->where('code', 'DEPO2')->where('name', 'Dépôt deux')->where('kind', 'quarantine')
                ->where('is_active', true)->where('is_default', false)->etc())
            ->has('warehouses.1', fn (Assert $row) => $row
                ->where('code', 'MAIN')->where('kind', 'company')->where('is_default', true)->etc()));
    }

    public function test_the_default_mark_follows_the_setting(): void
    {
        Warehouse::factory()->create(['code' => 'DEPO2']);
        Setting::where('key', 'default_receiving_warehouse')->update(['value' => 'DEPO2']);
        app(\App\Support\Settings\DatabaseSettings::class)->forget();

        $this->index()->assertInertia(fn (Assert $page) => $page
            ->where('warehouses.0.is_default', true)->where('warehouses.1.is_default', false));
    }

    public function test_inactive_warehouses_are_hidden_unless_asked_for(): void
    {
        Warehouse::factory()->inactive()->create(['code' => 'OLD1']);

        $this->index()->assertInertia(fn (Assert $page) => $page->has('warehouses', 1));
        $this->index(['show_inactive' => 1])->assertInertia(fn (Assert $page) => $page->has('warehouses', 2)->where('filters.show_inactive', true));
    }

    public function test_it_filters_by_kind_and_ignores_a_kind_that_does_not_exist(): void
    {
        Warehouse::factory()->ofKind(WarehouseKind::Quarantine)->create(['code' => 'QUA1']);

        $this->index(['kind' => 'quarantine'])->assertInertia(fn (Assert $page) => $page
            ->has('warehouses', 1)->where('warehouses.0.code', 'QUA1')->where('filters.kind', 'quarantine'));

        $this->index(['kind' => 'furniture'])->assertInertia(fn (Assert $page) => $page->has('warehouses', 2)->where('filters.kind', ''));
    }

    public function test_the_search_finds_a_code_or_a_name_ignoring_capitals(): void
    {
        Warehouse::factory()->create(['code' => 'DEPO2', 'name' => 'Dépôt Matières']);
        Warehouse::factory()->create(['code' => 'ZZ9', 'name' => 'Autre']);

        $codes = fn (string $term) => collect(Assert::fromTestResponse($this->index(['search' => $term]))->toArray()['props']['warehouses'])
            ->pluck('code')->all();

        $this->assertSame(['DEPO2'], $codes('depo2'));
        $this->assertSame(['DEPO2'], $codes('MATIÈRES'));
        $this->assertSame(['MAIN'], $codes('principal'));
        $this->assertSame([], $codes('nothing like this'));
    }

    public function test_the_list_offers_the_three_kinds(): void
    {
        $this->index()->assertInertia(fn (Assert $page) => $page->where('kinds', ['company', 'customer_goods', 'quarantine']));
    }

    // -------------------------------------------------------------- create

    public function test_the_form_is_closed_to_those_who_may_not_manage_warehouses(): void
    {
        $this->actingAs($this->member)->get(route('inventory.warehouses.create'))->assertForbidden();
    }

    public function test_the_form_offers_the_kinds(): void
    {
        $this->actingAs($this->admin)->get(route('inventory.warehouses.create'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Inventory/Warehouses/Create')->has('kinds', 3));
    }

    public function test_an_administrator_adds_a_warehouse_and_is_told_so(): void
    {
        $this->actingAs($this->admin)->postJson(route('inventory.warehouses.store'), ['code' => 'depo2', 'name' => ' Dépôt deux ', 'kind' => 'quarantine'])
            ->assertRedirect(route('inventory.warehouses.index'))
            ->assertSessionHas('success', __('Warehouse :code created.', ['code' => 'DEPO2']));

        $warehouse = Warehouse::where('code', 'DEPO2')->sole();

        $this->assertSame('Dépôt deux', $warehouse->name);
        $this->assertSame(WarehouseKind::Quarantine, $warehouse->kind);
        $this->assertTrue($warehouse->is_active);
    }

    public function test_those_who_may_not_manage_warehouses_cannot_add_one(): void
    {
        $this->postJson(route('inventory.warehouses.store'), ['code' => 'DEPO2', 'name' => 'X', 'kind' => 'company'])->assertUnauthorized();
        $this->actingAs($this->member)->postJson(route('inventory.warehouses.store'), ['code' => 'DEPO2', 'name' => 'X', 'kind' => 'company'])->assertForbidden();

        $this->assertSame(1, Warehouse::count());
    }

    public function test_bad_entries_are_refused_field_by_field(): void
    {
        foreach ([
            ['code', ['code' => '', 'name' => 'X', 'kind' => 'company']],
            ['code', ['code' => 'A', 'name' => 'X', 'kind' => 'company']],
            ['code', ['code' => 'ABCDEFGHIJK', 'name' => 'X', 'kind' => 'company']],
            ['code', ['code' => 'AB-1', 'name' => 'X', 'kind' => 'company']],
            ['code', ['code' => 'main', 'name' => 'X', 'kind' => 'company']],
            ['name', ['code' => 'OK1', 'name' => '', 'kind' => 'company']],
            ['name', ['code' => 'OK1', 'name' => str_repeat('x', 151), 'kind' => 'company']],
            ['kind', ['code' => 'OK1', 'name' => 'X', 'kind' => '']],
            ['kind', ['code' => 'OK1', 'name' => 'X', 'kind' => 'furniture']],
        ] as [$field, $payload]) {
            $this->actingAs($this->admin)->postJson(route('inventory.warehouses.store'), $payload)->assertJsonValidationErrors($field);
        }

        $this->assertSame(1, Warehouse::count());
    }

    public function test_the_error_messages_are_in_the_language_of_the_person(): void
    {
        $this->withSession(['locale' => 'fr'])->actingAs($this->admin)
            ->postJson(route('inventory.warehouses.store'), ['code' => 'main', 'name' => '', 'kind' => ''])
            ->assertJsonPath('errors.code.0', 'Ce code est déjà utilisé.')
            ->assertJsonPath('errors.name.0', 'Saisissez un nom de 150 caractères au maximum.')
            ->assertJsonPath('errors.kind.0', 'Choisissez un genre.');
    }

    // ---------------------------------------------------------------- edit

    public function test_the_edit_page_carries_the_warehouse_and_whether_it_can_be_the_default(): void
    {
        $quarantine = Warehouse::factory()->ofKind(WarehouseKind::Quarantine)->create(['code' => 'QUA1']);
        $inactive = Warehouse::factory()->inactive()->create(['code' => 'OLD1']);
        $company = Warehouse::factory()->create(['code' => 'DEPO2']);

        $edit = fn (Warehouse $w) => Assert::fromTestResponse($this->actingAs($this->admin)->get(route('inventory.warehouses.edit', $w)))
            ->toArray()['props']['warehouse'];

        $main = $edit($this->main());
        $this->assertSame('MAIN', $main['code']);
        $this->assertTrue($main['is_default']);
        $this->assertTrue($main['can_be_default']);

        $this->assertFalse($edit($company)['is_default']);
        $this->assertTrue($edit($company)['can_be_default']);
        $this->assertFalse($edit($quarantine)['can_be_default']);
        $this->assertFalse($edit($inactive)['can_be_default']);
    }

    public function test_the_edit_page_is_closed_to_those_who_may_not_manage_warehouses(): void
    {
        $this->actingAs($this->member)->get(route('inventory.warehouses.edit', $this->main()))->assertForbidden();
        $this->actingAs($this->admin)->get(route('inventory.warehouses.edit', 999999))->assertNotFound();
    }

    // -------------------------------------------------------------- update

    public function test_it_saves_the_changes_and_says_so(): void
    {
        $depot = Warehouse::factory()->create(['code' => 'DEPO2', 'name' => 'Ancien']);

        $this->actingAs($this->admin)->putJson(route('inventory.warehouses.update', $depot), $this->editPayload(['name' => 'Nouveau', 'is_active' => false]))
            ->assertRedirect(route('inventory.warehouses.index'))
            ->assertSessionHas('success', __('Warehouse :code saved.', ['code' => 'DEPO2']));

        $this->assertSame('Nouveau', $depot->fresh()->name);
        $this->assertFalse($depot->fresh()->is_active);
    }

    public function test_the_code_and_the_kind_cannot_be_changed_from_the_form(): void
    {
        $depot = Warehouse::factory()->create(['code' => 'DEPO2']);

        $this->actingAs($this->admin)->putJson(route('inventory.warehouses.update', $depot), $this->editPayload(['code' => 'HACK', 'kind' => 'quarantine']))->assertRedirect();

        $this->assertSame('DEPO2', $depot->fresh()->code);
        $this->assertSame(WarehouseKind::Company, $depot->fresh()->kind);
    }

    public function test_the_default_warehouse_cannot_be_switched_off_and_the_form_says_why(): void
    {
        $this->withSession(['locale' => 'fr'])->actingAs($this->admin)
            ->putJson(route('inventory.warehouses.update', $this->main()), $this->editPayload(['name' => 'Dépôt principal', 'is_active' => false]))
            ->assertSessionHasErrors(['form' => "C'est l'entrepôt de réception par défaut : choisissez-en un autre avant de le désactiver."]);

        $this->assertTrue($this->main()->is_active);
    }

    public function test_bad_entries_are_refused_and_nothing_changes(): void
    {
        $depot = Warehouse::factory()->create(['code' => 'DEPO2', 'name' => 'Ancien']);

        foreach ([['name', ['name' => '']], ['name', ['name' => str_repeat('x', 151)]], ['is_active', ['is_active' => null]]] as [$field, $override]) {
            $this->actingAs($this->admin)->putJson(route('inventory.warehouses.update', $depot), $this->editPayload($override))->assertJsonValidationErrors($field);
        }

        $this->assertSame('Ancien', $depot->fresh()->name);
    }

    public function test_those_who_may_not_manage_warehouses_cannot_change_one(): void
    {
        $depot = Warehouse::factory()->create(['code' => 'DEPO2', 'name' => 'Ancien']);

        $this->putJson(route('inventory.warehouses.update', $depot), $this->editPayload())->assertUnauthorized();
        $this->actingAs($this->member)->putJson(route('inventory.warehouses.update', $depot), $this->editPayload(['name' => 'Hacked']))->assertForbidden();

        $this->assertSame('Ancien', $depot->fresh()->name);
    }

    // ------------------------------------------------------------- default

    public function test_a_warehouse_is_made_the_default_and_the_person_is_told(): void
    {
        $depot = Warehouse::factory()->create(['code' => 'DEPO2']);

        $this->actingAs($this->admin)->post(route('inventory.warehouses.default', $depot))
            ->assertRedirect()
            ->assertSessionHas('success', __('Warehouse :code is now the default receiving warehouse.', ['code' => 'DEPO2']));

        $this->assertSame('DEPO2', Setting::where('key', 'default_receiving_warehouse')->value('value'));
    }

    public function test_a_warehouse_that_cannot_be_the_default_is_refused_on_the_page(): void
    {
        $quarantine = Warehouse::factory()->ofKind(WarehouseKind::Quarantine)->create(['code' => 'QUA1']);

        $this->actingAs($this->admin)->post(route('inventory.warehouses.default', $quarantine))->assertSessionHasErrors('form');

        $this->assertSame('MAIN', Setting::where('key', 'default_receiving_warehouse')->value('value'));
    }

    public function test_those_who_may_not_manage_warehouses_cannot_change_the_default(): void
    {
        $depot = Warehouse::factory()->create(['code' => 'DEPO2']);

        $this->actingAs($this->member)->post(route('inventory.warehouses.default', $depot))->assertForbidden();

        $this->assertSame('MAIN', Setting::where('key', 'default_receiving_warehouse')->value('value'));
    }
}
