<?php

namespace Tests\Feature\Core;

use App\Actions\Core\CreateUnit;
use App\Actions\Core\UnitChanges;
use App\Actions\Core\UnitDetails;
use App\Actions\Core\UpdateUnit;
use App\Domain\Shared\Exceptions\InvalidUnitDefinition;
use App\Domain\Shared\Exceptions\UnitInUse;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use App\Models\AuditLog;
use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;
use App\Models\User;
use App\Support\Units\DatabaseUnitCatalog;
use Database\Seeders\UnitsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateUnitTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private UnitOfMeasure $yard;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->seed(UnitsSeeder::class);

        $this->yard = app(CreateUnit::class)->handle($this->admin, new UnitDetails(
            code: 'yd',
            category: 'length',
            factorToBase: '0.9144',
            names: ['ar' => 'ياردة', 'fr' => 'Yard', 'en' => 'Yard'],
            symbol: 'yd',
        ));
    }

    private function changes(array $override = []): UnitChanges
    {
        return new UnitChanges(...array_merge([
            'names' => ['ar' => 'ياردة', 'fr' => 'Yard', 'en' => 'Yard'],
            'symbol' => 'yd',
            'isActive' => true,
            'factorToBase' => null,
        ], $override));
    }

    private function update(UnitOfMeasure $unit, array $override = [], ?User $actor = null): UnitOfMeasure
    {
        return app(UpdateUnit::class)->handle($actor ?? $this->admin, $unit, $this->changes($override));
    }

    private function unit(string $code): UnitOfMeasure
    {
        return UnitOfMeasure::where('code', $code)->sole();
    }

    public function test_it_renames_a_unit_and_changes_its_symbol(): void
    {
        $this->update($this->yard, ['names' => ['fr' => 'Yard anglais'], 'symbol' => 'yrd']);

        $saved = $this->yard->fresh();

        $this->assertSame(['fr' => 'Yard anglais'], $saved->names);
        $this->assertSame('yrd', $saved->symbol);
        $this->assertSame('yd', $saved->code);
        $this->assertSame('length', $saved->category);
        $this->assertSame('0.91440000', $saved->factor_to_base);
    }

    public function test_a_standard_unit_can_be_renamed_too(): void
    {
        $this->update($this->unit('cm'), ['names' => ['ar' => 'سم', 'fr' => 'cm', 'en' => 'cm'], 'symbol' => 'cm']);

        $this->assertSame('سم', $this->unit('cm')->names['ar']);
    }

    public function test_a_unit_that_is_not_a_base_unit_can_be_switched_off_and_on(): void
    {
        $this->update($this->yard, ['isActive' => false]);
        $this->assertFalse($this->yard->fresh()->is_active);

        $this->update($this->yard, ['isActive' => true]);
        $this->assertTrue($this->yard->fresh()->is_active);
    }

    public function test_a_base_unit_cannot_be_switched_off(): void
    {
        $meter = $this->unit('m');

        try {
            $this->update($meter, ['names' => $meter->names, 'symbol' => 'm', 'isActive' => false]);
            $this->fail('Expected a refusal.');
        } catch (InvalidUnitDefinition $e) {
            $this->assertSame('base_unit_inactive', $e->context()['reason']);
            $this->assertTrue($meter->fresh()->is_active);
        }
    }

    public function test_the_factor_of_an_unused_unit_can_be_corrected_and_conversions_follow(): void
    {
        $this->update($this->yard, ['factorToBase' => '0.91']);

        $this->assertSame('0.91000000', $this->yard->fresh()->factor_to_base);

        $converted = app(DatabaseUnitCatalog::class)->converter()->convert(Quantity::of('10', new Unit('yd')), new Unit('m'));

        $this->assertSame('9.1000', $converted->value());
    }

    public function test_the_factor_of_a_unit_in_use_cannot_change(): void
    {
        Item::factory()->count(2)->create(['unit_id' => $this->yard->id]);

        try {
            $this->update($this->yard, ['factorToBase' => '0.91']);
            $this->fail('Expected a refusal.');
        } catch (UnitInUse $e) {
            $this->assertSame(2, $e->context()['items']);
            $this->assertSame('0.91440000', $this->yard->fresh()->factor_to_base);
        }
    }

    public function test_the_same_factor_written_differently_is_not_a_change_even_when_in_use(): void
    {
        Item::factory()->create(['unit_id' => $this->yard->id]);

        $this->update($this->yard, ['factorToBase' => '0.9144000', 'symbol' => 'yrd']);

        $this->assertSame('yrd', $this->yard->fresh()->symbol);
        $this->assertSame('0.91440000', $this->yard->fresh()->factor_to_base);
    }

    public function test_the_factor_of_a_base_unit_never_changes(): void
    {
        $meter = $this->unit('m');

        try {
            $this->update($meter, ['names' => $meter->names, 'symbol' => 'm', 'factorToBase' => '2']);
            $this->fail('Expected a refusal.');
        } catch (InvalidUnitDefinition $e) {
            $this->assertSame('base_factor', $e->context()['reason']);
            $this->assertSame('1.00000000', $meter->fresh()->factor_to_base);
        }
    }

    public function test_a_corrected_factor_must_be_valid(): void
    {
        foreach (['0', '-1', 'abc', '1.123456789'] as $bad) {
            try {
                $this->update($this->yard, ['factorToBase' => $bad]);
                $this->fail("Expected '{$bad}' to be refused.");
            } catch (InvalidUnitDefinition $e) {
                $this->assertSame('factor', $e->context()['reason']);
            }
        }

        $this->assertSame('0.91440000', $this->yard->fresh()->factor_to_base);
    }

    public function test_the_labels_must_be_valid(): void
    {
        foreach ([['names' => []], ['symbol' => 'y d'], ['symbol' => '']] as $bad) {
            try {
                $this->update($this->yard, $bad);
                $this->fail('Expected a refusal.');
            } catch (InvalidUnitDefinition) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame('yd', $this->yard->fresh()->symbol);
    }

    public function test_anyone_but_the_administrator_is_refused_and_nothing_changes(): void
    {
        try {
            $this->update($this->yard, ['symbol' => 'hack'], User::factory()->create());
            $this->fail('Expected a refusal.');
        } catch (AuthorizationException) {
            $this->assertSame('yd', $this->yard->fresh()->symbol);
        }
    }

    public function test_the_audit_trail_shows_only_what_changed(): void
    {
        $this->update($this->yard, ['symbol' => 'yrd']);

        $log = AuditLog::forSubject($this->yard)->where('event', 'updated')->sole();

        $this->assertSame(['symbol' => 'yd'], $log->old_values);
        $this->assertSame(['symbol' => 'yrd'], $log->new_values);
    }

    public function test_saving_unchanged_labels_in_three_languages_leaves_no_trace(): void
    {
        $this->update($this->yard);

        $this->assertSame(0, AuditLog::forSubject($this->yard)->where('event', 'updated')->count());
    }
}
