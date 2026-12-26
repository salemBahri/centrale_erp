<?php

namespace Tests\Feature\Core;

use App\Models\AuditLog;
use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;
use App\Support\Access\RoleMatrix;
use Database\Seeders\UnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitDecimalsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UnitsSeeder::class);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'code' => 'yd',
            'category' => 'length',
            'factor_to_base' => '0.9144',
            'symbol' => 'yd',
            'names' => ['ar' => 'ياردة', 'fr' => 'Yard', 'en' => 'Yard'],
            'decimals' => 2,
        ], $override);
    }

    private function yard(): UnitOfMeasure
    {
        $this->actingAs($this->userWithRole(RoleMatrix::ADMINISTRATION))
            ->post(route('inventory.units.store'), $this->payload())
            ->assertRedirect(route('inventory.units.index'));

        return UnitOfMeasure::where('code', 'yd')->firstOrFail();
    }

    private function update(UnitOfMeasure $unit, array $override = [])
    {
        return $this->put(route('inventory.units.update', $unit), array_merge([
            'symbol' => $unit->symbol,
            'names' => $unit->names,
            'is_active' => true,
        ], $override));
    }

    public function test_the_standard_units_come_with_their_scale(): void
    {
        $scale = UnitOfMeasure::pluck('decimals', 'code')->map(fn ($d) => (int) $d)->all();

        $this->assertSame(0, $scale['pce']);
        $this->assertSame(3, $scale['m']);
        $this->assertSame(1, $scale['cm']);
        $this->assertSame(0, $scale['mm']);
        $this->assertSame(0, $scale['g']);
    }

    public function test_seeding_again_does_not_touch_an_edited_scale(): void
    {
        UnitOfMeasure::where('code', 'm')->update(['decimals' => 2]);

        $this->seed(UnitsSeeder::class);

        $this->assertSame(2, (int) UnitOfMeasure::where('code', 'm')->value('decimals'));
    }

    public function test_a_unit_is_created_with_its_scale(): void
    {
        $this->assertSame(2, $this->yard()->decimals);
    }

    public function test_a_missing_scale_defaults_to_three(): void
    {
        $this->actingAs($this->userWithRole(RoleMatrix::ADMINISTRATION))
            ->post(route('inventory.units.store'), $this->payload(['decimals' => null]))
            ->assertRedirect();

        $this->assertSame(3, UnitOfMeasure::where('code', 'yd')->firstOrFail()->decimals);
    }

    public function test_the_scale_must_be_a_whole_number_from_zero_to_six(): void
    {
        $this->actingAs($this->userWithRole(RoleMatrix::ADMINISTRATION));

        foreach (['7', '-1', 'abc', '1.5'] as $bad) {
            $this->post(route('inventory.units.store'), $this->payload(['decimals' => $bad]))
                ->assertSessionHasErrors('decimals');
        }

        $this->assertNull(UnitOfMeasure::where('code', 'yd')->first());
    }

    public function test_the_scale_can_change_while_no_item_uses_the_unit(): void
    {
        $unit = $this->yard();

        $this->update($unit, ['decimals' => 4])->assertSessionHasNoErrors();

        $this->assertSame(4, $unit->fresh()->decimals);
    }

    public function test_the_scale_is_fixed_once_an_item_uses_the_unit(): void
    {
        $unit = $this->yard();
        Item::factory()->create(['unit_id' => $unit->id]);

        $this->update($unit, ['decimals' => 4])->assertSessionHasErrors('decimals');
        $this->update($unit, ['decimals' => 2])->assertSessionHasNoErrors();

        $this->assertSame(2, $unit->fresh()->decimals);
    }

    public function test_changing_the_scale_is_audited(): void
    {
        $unit = $this->yard();

        $this->update($unit, ['decimals' => 5]);

        $log = AuditLog::forSubject($unit)->where('event', 'updated')->sole();

        $this->assertEquals(5, $log->new_values['decimals']);
    }

    public function test_only_the_roles_that_manage_units_may_set_the_scale(): void
    {
        foreach ([RoleMatrix::SALES, RoleMatrix::PRODUCTION_MANAGER, RoleMatrix::WORKSHOP_SUPERVISOR, RoleMatrix::ACCOUNTING] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->post(route('inventory.units.store'), $this->payload())
                ->assertForbidden();
        }

        $this->actingAs($this->userWithRole(RoleMatrix::STOCK_MANAGER))
            ->post(route('inventory.units.store'), $this->payload())
            ->assertRedirect();
    }
}
