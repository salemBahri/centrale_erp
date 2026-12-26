<?php

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\Items\ItemType;
use App\Domain\Shared\Permission;
use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;
use App\Models\User;
use App\Support\Access\RoleMatrix;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\UnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ItemIndexTest extends TestCase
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
        $this->seed(UnitsSeeder::class);
    }

    private function item(array $attributes = []): Item
    {
        return Item::factory()->create($attributes);
    }

    private function index(array $query = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)->get(route('inventory.items.index', $query));
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('inventory.items.index'))->assertRedirect(route('login'));
    }

    public function test_any_signed_in_user_can_look_at_the_items(): void
    {
        $this->item();

        $this->index(as: $this->member)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Inventory/Items/Index')->has('items.data', 1));
    }

    public function test_a_row_carries_what_the_list_shows(): void
    {
        $this->item([
            'code' => 'FAB-00001',
            'type' => ItemType::Fabric,
            'unit_id' => UnitOfMeasure::where('code', 'm')->value('id'),
            'names' => ['fr' => 'Velours', 'ar' => 'مخمل'],
            'can_be_purchased' => true,
            'can_be_sold' => false,
            'sale_price' => '40',
            'standard_cost' => '25.5',
        ]);

        $this->index()->assertInertia(fn (Assert $page) => $page
            ->has('items.data.0', fn (Assert $row) => $row
                ->where('code', 'FAB-00001')
                ->where('name', 'Velours')
                ->where('type', 'fabric')
                ->where('unit', 'm')
                ->where('can_be_purchased', true)
                ->where('can_be_sold', false)
                ->where('tracks_stock', true)
                ->where('sale_price', '40.000')
                ->where('standard_cost', '25.500')
                ->where('is_active', true)
                ->etc()));
    }

    public function test_the_name_follows_the_language_of_the_session(): void
    {
        $this->item(['names' => ['fr' => 'Velours', 'ar' => 'مخمل']]);

        $this->withSession(['locale' => 'ar'])->actingAs($this->admin)->get(route('inventory.items.index'))
            ->assertInertia(fn (Assert $page) => $page->where('items.data.0.name', 'مخمل'));
    }

    public function test_the_list_is_ordered_by_code(): void
    {
        $this->item(['code' => 'TST-00003']);
        $this->item(['code' => 'TST-00001']);
        $this->item(['code' => 'TST-00002']);

        $this->index()->assertInertia(fn (Assert $page) => $page
            ->where('items.data.0.code', 'TST-00001')
            ->where('items.data.1.code', 'TST-00002')
            ->where('items.data.2.code', 'TST-00003'));
    }

    public function test_inactive_items_are_hidden_unless_asked_for(): void
    {
        $this->item(['code' => 'TST-00001']);
        $this->item(['code' => 'TST-00002', 'is_active' => false]);

        $this->index()->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.code', 'TST-00001')
            ->where('filters.show_inactive', false));

        $this->index(['show_inactive' => 1])->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 2)
            ->where('filters.show_inactive', true));
    }

    public function test_it_filters_by_type_and_ignores_a_type_that_does_not_exist(): void
    {
        $this->item(['code' => 'TST-00001', 'type' => ItemType::Fabric]);
        $this->item(['code' => 'TST-00002', 'type' => ItemType::Service]);

        $this->index(['type' => 'fabric'])->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.code', 'TST-00001')
            ->where('filters.type', 'fabric'));

        $this->index(['type' => 'furniture'])->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 2)
            ->where('filters.type', ''));
    }

    public function test_the_search_finds_a_code_or_a_name_in_any_language_ignoring_capitals(): void
    {
        $this->item(['code' => 'FAB-00007', 'names' => ['fr' => 'Tissu Velours']]);
        $this->item(['code' => 'TST-00002', 'names' => ['ar' => 'قماش مخمل']]);
        $this->item(['code' => 'TST-00003', 'names' => ['en' => 'Oak Board']]);
        $this->item(['code' => 'TST-00004', 'names' => ['fr' => 'Mousse']]);

        $codes = fn (string $term) => collect(
            Assert::fromTestResponse($this->index(['search' => $term]))->toArray()['props']['items']['data'],
        )->pluck('code')->all();

        $this->assertSame(['FAB-00007'], $codes('fab-00007'));
        $this->assertSame(['FAB-00007'], $codes('VELOURS'));
        $this->assertSame(['TST-00002'], $codes('مخمل'));
        $this->assertSame(['TST-00003'], $codes('oak'));
        $this->assertSame([], $codes('nothing like this'));
    }

    public function test_percent_and_underscore_in_a_search_mean_themselves(): void
    {
        $this->item(['code' => 'TST-00001', 'names' => ['fr' => 'Coton 100% pur']]);
        $this->item(['code' => 'TST-00002', 'names' => ['fr' => 'Coton mixte']]);
        $this->item(['code' => 'TST-00003', 'names' => ['fr' => 'Fil_rouge']]);
        $this->item(['code' => 'TST-00004', 'names' => ['fr' => 'Filxrouge']]);

        $this->index(['search' => '%'])->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)->where('items.data.0.code', 'TST-00001'));

        $this->index(['search' => 'fil_r'])->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)->where('items.data.0.code', 'TST-00003'));
    }

    public function test_the_filters_combine(): void
    {
        $this->item(['code' => 'TST-00001', 'type' => ItemType::Fabric, 'names' => ['fr' => 'Velours bleu']]);
        $this->item(['code' => 'TST-00002', 'type' => ItemType::Fabric, 'names' => ['fr' => 'Lin']]);
        $this->item(['code' => 'TST-00003', 'type' => ItemType::Foam, 'names' => ['fr' => 'Velours mousse']]);

        $this->index(['type' => 'fabric', 'search' => 'velours'])->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)->where('items.data.0.code', 'TST-00001'));
    }

    public function test_it_shows_25_items_a_page_and_the_filters_follow_to_the_next_page(): void
    {
        Item::factory()->count(30)->sequence(fn ($s) => ['code' => sprintf('TST-%05d', $s->index + 1), 'type' => ItemType::Fabric])->create();

        $this->index(['type' => 'fabric'])->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 25)
            ->where('items.total', 30)
            ->where('items.from', 1)
            ->where('items.to', 25)
            ->where('items.prev_page_url', null)
            ->where('items.next_page_url', fn ($url) => str_contains($url, 'page=2') && str_contains($url, 'type=fabric')));

        $this->index(['type' => 'fabric', 'page' => 2])->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 5)
            ->where('items.from', 26)
            ->where('items.data.0.code', 'TST-00026'));
    }

    public function test_the_standard_cost_is_sent_only_to_those_who_may_see_costs(): void
    {
        $this->item(['standard_cost' => '25.5']);

        $this->index()->assertInertia(fn (Assert $page) => $page
            ->where('can.view_costs', true)
            ->where('items.data.0.standard_cost', '25.500'));

        $this->index(as: $this->member)->assertInertia(fn (Assert $page) => $page
            ->where('can.view_costs', false)
            ->missing('items.data.0.standard_cost'));
    }

    public function test_an_administrator_without_the_costs_permission_gets_no_cost_either(): void
    {
        $this->admin = $this->withoutPermission($this->admin, Permission::COSTS_VIEW);
        $this->item(['standard_cost' => '7777.123']);

        $response = $this->index();

        $response->assertInertia(fn (Assert $page) => $page->missing('items.data.0.standard_cost'));
        $this->assertStringNotContainsString('7777.123', $response->getContent());
    }

    public function test_only_those_who_may_manage_items_are_told_so(): void
    {
        $this->index()->assertInertia(fn (Assert $page) => $page->where('can.manage', true));
        $this->index(as: $this->member)->assertInertia(fn (Assert $page) => $page->where('can.manage', false));
    }

    public function test_the_list_offers_the_eight_types(): void
    {
        $this->index()->assertInertia(fn (Assert $page) => $page->has('types', 8));
    }
}
