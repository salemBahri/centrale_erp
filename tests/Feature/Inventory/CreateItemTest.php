<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\CreateItem;
use App\Actions\Inventory\ItemDetails;
use App\Actions\Settings\ChangeSetting;
use App\Domain\Inventory\Exceptions\InvalidItem;
use App\Domain\Inventory\Items\ItemType;
use App\Domain\Shared\Exceptions\InvalidSettingValue;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\Exceptions\UnknownUnit;
use App\Domain\Shared\Permission;
use App\Models\AuditLog;
use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\UnitsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CreateItemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->seed(SettingsSeeder::class);
        $this->seed(UnitsSeeder::class);
    }

    private function details(array $override = []): ItemDetails
    {
        return new ItemDetails(...array_merge([
            'names' => ['fr' => 'Tissu velours', 'ar' => 'قماش مخمل'],
            'canBePurchased' => true,
            'canBeSold' => false,
            'tracksStock' => true,
            'salePrice' => null,
            'standardCost' => '25.5',
        ], $override));
    }

    private function create(ItemType $type = ItemType::Fabric, string $unit = 'm', ?ItemDetails $details = null, ?User $actor = null): Item
    {
        return app(CreateItem::class)->handle($actor ?? $this->admin, $type, $unit, $details ?? $this->details());
    }

    private function setting(string $key, string $value): void
    {
        app(ChangeSetting::class)->handle($this->admin, $key, $value);
    }

    public function test_it_creates_an_item_with_the_first_code_of_its_type(): void
    {
        $item = $this->create();

        $this->assertSame('FAB-00001', $item->code);
        $this->assertSame(ItemType::Fabric, $item->type);
        $this->assertSame('m', $item->unit->code);
        $this->assertSame(['ar' => 'قماش مخمل', 'fr' => 'Tissu velours'], $item->names);
        $this->assertTrue($item->can_be_purchased);
        $this->assertFalse($item->can_be_sold);
        $this->assertTrue($item->tracks_stock);
        $this->assertTrue($item->is_active);
        $this->assertNull($item->fresh()->sale_price);
        $this->assertSame('25.500', $item->fresh()->standard_cost);
    }

    public function test_codes_go_up_by_one_within_a_prefix_and_types_count_separately(): void
    {
        $this->assertSame('FAB-00001', $this->create()->code);
        $this->assertSame('FAB-00002', $this->create()->code);
        $this->assertSame('MAT-00001', $this->create(ItemType::RawMaterial, 'm2')->code);
        $this->assertSame('FAB-00003', $this->create()->code);
    }

    public function test_every_type_starts_its_code_with_its_own_prefix(): void
    {
        foreach (ItemType::cases() as $type) {
            $this->assertSame($type->defaultPrefix() . '-00001', $this->create($type, 'pce')->code, $type->value);
        }
    }

    public function test_changing_a_prefix_in_the_settings_applies_to_new_items_only(): void
    {
        $old = $this->create();

        $this->setting('item_code_prefix_fabric', 'tis');

        $this->assertSame('TIS-00001', $this->create()->code);
        $this->assertSame('FAB-00001', $old->fresh()->code);
    }

    public function test_two_types_that_share_a_prefix_share_one_counter(): void
    {
        $this->setting('item_code_prefix_packaging', 'ACC');

        $this->assertSame('ACC-00001', $this->create(ItemType::Accessory, 'pce')->code);
        $this->assertSame('ACC-00002', $this->create(ItemType::Packaging, 'pce')->code);
        $this->assertSame('ACC-00003', $this->create(ItemType::Accessory, 'pce')->code);
    }

    public function test_the_number_of_digits_comes_from_the_settings(): void
    {
        $this->setting('item_code_width', '6');

        $this->assertSame('FAB-000001', $this->create()->code);
    }

    public function test_the_settings_refuse_a_bad_prefix_or_width(): void
    {
        foreach ([['item_code_prefix_fabric', 'T I S'], ['item_code_prefix_fabric', 'TOOLONGPREFIX'], ['item_code_width', '2'], ['item_code_width', '9']] as [$key, $value]) {
            try {
                $this->setting($key, $value);
                $this->fail("Expected '{$value}' to be refused for {$key}.");
            } catch (InvalidSettingValue) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame('FAB', Setting::where('key', 'item_code_prefix_fabric')->value('value'));
    }

    public function test_a_service_is_counted_and_reserved_like_any_other_item_unless_told_otherwise(): void
    {
        $service = $this->create(ItemType::Service, 'pce', $this->details(['canBeSold' => true]));
        $this->assertTrue($service->tracks_stock);

        $other = $this->create(ItemType::Service, 'pce', $this->details(['tracksStock' => false]));
        $this->assertFalse($other->fresh()->tracks_stock);
    }

    public function test_anyone_but_the_administrator_is_refused_and_no_number_is_used(): void
    {
        $other = User::factory()->create();

        try {
            $this->create(actor: $other);
            $this->fail('Expected a refusal.');
        } catch (AuthorizationException) {
            $this->assertSame(0, Item::count());
            $this->assertSame(0, DB::table('number_sequences')->count());
        }
    }

    public function test_the_permission_to_manage_items_is_held_by_the_administrator_only(): void
    {
        $this->assertTrue(Gate::forUser($this->admin)->allows(Permission::ITEMS_MANAGE));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows(Permission::ITEMS_MANAGE));
    }

    public function test_an_item_that_is_refused_never_uses_up_a_code(): void
    {
        foreach ([
            $this->details(['names' => []]),
            $this->details(['names' => ['fr' => '   ']]),
            $this->details(['standardCost' => '-1']),
            $this->details(['salePrice' => '-0.5']),
        ] as $bad) {
            try {
                $this->create(details: $bad);
                $this->fail('Expected a refusal.');
            } catch (InvalidItem) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Item::count());
        $this->assertSame(0, DB::table('number_sequences')->count());
        $this->assertSame('FAB-00001', $this->create()->code);
    }

    public function test_an_unknown_unit_is_refused(): void
    {
        $this->expectException(UnknownUnit::class);

        $this->create(unit: 'roll');
    }

    public function test_a_unit_that_is_no_longer_in_use_is_refused(): void
    {
        UnitOfMeasure::where('code', 'kg')->first()->update(['is_active' => false]);

        try {
            $this->create(ItemType::RawMaterial, 'kg');
            $this->fail('Expected a refusal.');
        } catch (InvalidItem $e) {
            $this->assertSame('unit_inactive', $e->context()['reason']);
        }
    }

    public function test_the_unit_code_is_read_in_any_case(): void
    {
        $this->assertSame('m', $this->create(unit: ' M ')->unit->code);
    }

    public function test_a_missing_prefix_setting_is_reported_not_guessed(): void
    {
        Setting::where('key', 'item_code_prefix_fabric')->delete();
        app(\App\Support\Settings\DatabaseSettings::class)->forget();

        $this->expectException(SettingMissing::class);

        $this->create();
    }

    public function test_the_creation_is_audited_with_who_did_it(): void
    {
        $this->actingAs($this->admin);

        $item = $this->create();

        $log = AuditLog::forSubject($item)->where('event', 'created')->sole();

        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('FAB-00001', $log->new_values['code']);
        $this->assertNull($log->old_values);
    }
}
