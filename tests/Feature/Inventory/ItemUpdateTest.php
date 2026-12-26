<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\CreateItem;
use App\Actions\Inventory\ItemDetails;
use App\Domain\Inventory\Items\ItemType;
use App\Domain\Shared\Permission;
use App\Models\Inventory\Item;
use App\Models\User;
use App\Support\Access\RoleMatrix;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\UnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ItemUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->userWithRole(RoleMatrix::ADMINISTRATION);
        $this->seed(SettingsSeeder::class);
        $this->seed(UnitsSeeder::class);

        $this->item = app(CreateItem::class)->handle($this->admin, ItemType::Fabric, 'm', new ItemDetails(
            names: ['fr' => 'Velours', 'ar' => 'مخمل'],
            canBePurchased: true,
            canBeSold: false,
            tracksStock: true,
            salePrice: '40',
            standardCost: '25.5',
        ));
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'names' => ['ar' => 'مخمل', 'fr' => 'Velours', 'en' => ''],
            'can_be_purchased' => true,
            'can_be_sold' => false,
            'tracks_stock' => true,
            'sale_price' => '40',
            'standard_cost' => '25.5',
            'is_active' => true,
        ], $override);
    }

    private function update(array $override = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)->putJson(route('inventory.items.update', $this->item), $this->payload($override));
    }

    public function test_the_edit_page_carries_the_item(): void
    {
        $this->actingAs($this->admin)->get(route('inventory.items.edit', $this->item))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Inventory/Items/Edit')
                ->where('canViewCosts', true)
                ->has('item', fn (Assert $item) => $item
                    ->where('id', $this->item->id)
                    ->where('code', 'FAB-00001')
                    ->where('type', 'fabric')
                    ->where('unit', 'm')
                    ->where('names', ['ar' => 'مخمل', 'fr' => 'Velours', 'en' => ''])
                    ->where('can_be_purchased', true)
                    ->where('can_be_sold', false)
                    ->where('tracks_stock', true)
                    ->where('sale_price', '40.000')
                    ->where('standard_cost', '25.500')
                    ->where('is_active', true)));
    }

    public function test_the_edit_page_leaves_the_cost_out_for_those_who_may_not_see_it(): void
    {
        $this->admin = $this->withoutPermission($this->admin, Permission::COSTS_VIEW);

        $this->actingAs($this->admin)->get(route('inventory.items.edit', $this->item))
            ->assertInertia(fn (Assert $page) => $page->where('canViewCosts', false)->missing('item.standard_cost'));
    }

    public function test_the_edit_page_is_closed_to_those_who_may_not_manage_items(): void
    {
        $this->actingAs(User::factory()->create())->get(route('inventory.items.edit', $this->item))->assertForbidden();
    }

    public function test_an_item_that_does_not_exist_is_not_found(): void
    {
        $this->actingAs($this->admin)->get(route('inventory.items.edit', 999999))->assertNotFound();
    }

    public function test_it_saves_the_changes_and_says_so(): void
    {
        $this->update([
            'names' => ['ar' => '', 'fr' => 'Velours côtelé', 'en' => 'Corduroy'],
            'can_be_sold' => true,
            'tracks_stock' => false,
            'sale_price' => '55.250',
            'standard_cost' => '30',
        ])
            ->assertRedirect(route('inventory.items.index'))
            ->assertSessionHas('success', __('Item :code saved.', ['code' => 'FAB-00001']));

        $item = $this->item->fresh();

        $this->assertSame(['en' => 'Corduroy', 'fr' => 'Velours côtelé'], $item->names);
        $this->assertTrue($item->can_be_sold);
        $this->assertFalse($item->tracks_stock);
        $this->assertSame('55.250', $item->sale_price);
        $this->assertSame('30.000', $item->standard_cost);
    }

    public function test_the_code_the_type_and_the_unit_cannot_be_changed_from_the_form(): void
    {
        $this->update(['code' => 'HACK-1', 'type' => 'service', 'unit' => 'kg', 'unit_id' => 1])->assertRedirect();

        $item = $this->item->fresh();

        $this->assertSame('FAB-00001', $item->code);
        $this->assertSame(ItemType::Fabric, $item->type);
        $this->assertSame('m', $item->unit->code);
    }

    public function test_the_standard_cost_stays_as_it_is_for_those_who_may_not_see_costs(): void
    {
        $this->admin = $this->withoutPermission($this->admin, Permission::COSTS_VIEW);

        $this->update(['standard_cost' => '999', 'sale_price' => '50'])->assertRedirect();

        $item = $this->item->fresh();

        $this->assertSame('25.500', $item->standard_cost);
        $this->assertSame('50.000', $item->sale_price);
    }

    public function test_prices_can_be_cleared(): void
    {
        $this->update(['sale_price' => '', 'standard_cost' => ''])->assertRedirect();

        $item = $this->item->fresh();

        $this->assertNull($item->sale_price);
        $this->assertNull($item->standard_cost);
    }

    public function test_an_item_is_switched_off_and_on_from_its_page(): void
    {
        $this->update(['is_active' => false])->assertRedirect();
        $this->assertFalse($this->item->fresh()->is_active);

        $this->update(['is_active' => true])->assertRedirect();
        $this->assertTrue($this->item->fresh()->is_active);
    }

    public function test_bad_entries_are_refused_and_nothing_changes(): void
    {
        foreach ([
            ['names', ['names' => ['ar' => '', 'fr' => '', 'en' => '']]],
            ['sale_price', ['sale_price' => 'abc']],
            ['standard_cost', ['standard_cost' => '-1']],
            ['is_active', ['is_active' => null]],
            ['can_be_sold', ['can_be_sold' => null]],
        ] as [$field, $override]) {
            $this->update($override)->assertJsonValidationErrors($field);
        }

        $item = $this->item->fresh();

        $this->assertSame('40.000', $item->sale_price);
        $this->assertSame(['ar' => 'مخمل', 'fr' => 'Velours'], $item->names);
    }

    public function test_those_who_may_not_manage_items_are_refused(): void
    {
        $this->update(['sale_price' => '1'], User::factory()->create())->assertForbidden();

        $this->assertSame('40.000', $this->item->fresh()->sale_price);
    }

    public function test_a_guest_cannot_change_an_item(): void
    {
        $this->putJson(route('inventory.items.update', $this->item), $this->payload())->assertUnauthorized();
    }

    public function test_a_switched_off_item_leaves_the_default_list(): void
    {
        $this->update(['is_active' => false]);

        $this->actingAs($this->admin)->get(route('inventory.items.index'))
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 0));

        $this->actingAs($this->admin)->get(route('inventory.items.index', ['show_inactive' => 1]))
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 1)->where('items.data.0.is_active', false));
    }
}
