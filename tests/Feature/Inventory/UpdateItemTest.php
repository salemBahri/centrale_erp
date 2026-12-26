<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\CreateItem;
use App\Actions\Inventory\ItemDetails;
use App\Actions\Inventory\UpdateItem;
use App\Domain\Inventory\Exceptions\InvalidItem;
use App\Domain\Inventory\Items\ItemType;
use App\Models\AuditLog;
use App\Models\Inventory\Item;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\UnitsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateItemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->seed(SettingsSeeder::class);
        $this->seed(UnitsSeeder::class);

        $this->item = app(CreateItem::class)->handle($this->admin, ItemType::Fabric, 'm', $this->details());
    }

    private function details(array $override = []): ItemDetails
    {
        return new ItemDetails(...array_merge([
            'names' => ['fr' => 'Tissu velours'],
            'canBePurchased' => true,
            'canBeSold' => false,
            'tracksStock' => true,
            'salePrice' => '40',
            'standardCost' => '25.5',
        ], $override));
    }

    private function update(?ItemDetails $details = null, ?User $actor = null): Item
    {
        return app(UpdateItem::class)->handle($actor ?? $this->admin, $this->item, $details ?? $this->details());
    }

    public function test_it_changes_names_flags_and_prices(): void
    {
        $this->update($this->details([
            'names' => ['fr' => 'Velours', 'ar' => 'مخمل'],
            'canBeSold' => true,
            'tracksStock' => false,
            'salePrice' => '55.250',
            'standardCost' => null,
        ]));

        $item = $this->item->fresh();

        $this->assertSame(['ar' => 'مخمل', 'fr' => 'Velours'], $item->names);
        $this->assertTrue($item->can_be_sold);
        $this->assertFalse($item->tracks_stock);
        $this->assertSame('55.250', $item->sale_price);
        $this->assertNull($item->standard_cost);
    }

    public function test_the_code_the_type_and_the_unit_stay_as_they_were(): void
    {
        $this->update($this->details(['names' => ['fr' => 'Autre nom']]));

        $item = $this->item->fresh();

        $this->assertSame('FAB-00001', $item->code);
        $this->assertSame(ItemType::Fabric, $item->type);
        $this->assertSame('m', $item->unit->code);
    }

    public function test_the_audit_trail_shows_only_what_changed(): void
    {
        $this->update($this->details(['salePrice' => '45']));

        $log = AuditLog::forSubject($this->item)->where('event', 'updated')->sole();

        $this->assertSame(['sale_price' => '40.000'], $log->old_values);
        $this->assertSame(['sale_price' => '45.000'], $log->new_values);
    }

    public function test_saving_without_a_change_leaves_no_trace(): void
    {
        $this->update();

        $this->assertSame(0, AuditLog::forSubject($this->item)->where('event', 'updated')->count());
    }

    public function test_an_item_with_three_names_saved_unchanged_leaves_no_trace(): void
    {
        $names = ['ar' => 'مخمل', 'fr' => 'Velours', 'en' => 'Velvet'];
        $item = app(CreateItem::class)->handle($this->admin, ItemType::Fabric, 'm', $this->details(['names' => $names]));

        app(UpdateItem::class)->handle($this->admin, $item, $this->details(['names' => $names]));

        $this->assertSame(0, AuditLog::forSubject($item)->where('event', 'updated')->count());
    }

    public function test_changing_one_of_three_names_is_recorded(): void
    {
        $names = ['ar' => 'مخمل', 'fr' => 'Velours', 'en' => 'Velvet'];
        $item = app(CreateItem::class)->handle($this->admin, ItemType::Fabric, 'm', $this->details(['names' => $names]));

        app(UpdateItem::class)->handle($this->admin, $item, $this->details(['names' => array_merge($names, ['en' => 'Plush velvet'])]));

        $this->assertSame('Plush velvet', $item->fresh()->names['en']);
        $this->assertSame(1, AuditLog::forSubject($item)->where('event', 'updated')->count());
    }

    public function test_an_item_can_be_deactivated_and_brought_back(): void
    {
        $this->update($this->details(['isActive' => false]));
        $this->assertFalse($this->item->fresh()->is_active);

        $this->update($this->details(['isActive' => true]));
        $this->assertTrue($this->item->fresh()->is_active);

        $this->assertSame(1, Item::count());
    }

    public function test_anyone_but_the_administrator_is_refused_and_nothing_changes(): void
    {
        try {
            $this->update($this->details(['salePrice' => '99']), User::factory()->create());
            $this->fail('Expected a refusal.');
        } catch (AuthorizationException) {
            $this->assertSame('40.000', $this->item->fresh()->sale_price);
        }
    }

    public function test_invalid_details_are_refused_and_nothing_changes(): void
    {
        foreach ([$this->details(['names' => []]), $this->details(['salePrice' => '-1'])] as $bad) {
            try {
                $this->update($bad);
                $this->fail('Expected a refusal.');
            } catch (InvalidItem) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame('40.000', $this->item->fresh()->sale_price);
        $this->assertSame(['fr' => 'Tissu velours'], $this->item->fresh()->names);
    }
}
