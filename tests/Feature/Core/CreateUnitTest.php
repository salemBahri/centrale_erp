<?php

namespace Tests\Feature\Core;

use App\Actions\Core\CreateUnit;
use App\Actions\Core\UnitDetails;
use App\Domain\Shared\Exceptions\InvalidUnitDefinition;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use App\Models\AuditLog;
use App\Models\Core\UnitOfMeasure;
use App\Models\User;
use App\Support\Units\DatabaseUnitCatalog;
use Database\Seeders\UnitsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateUnitTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
        $this->seed(UnitsSeeder::class);
    }

    private function details(array $override = []): UnitDetails
    {
        return new UnitDetails(...array_merge([
            'code' => 'yd',
            'category' => 'length',
            'factorToBase' => '0.9144',
            'names' => ['ar' => 'ياردة', 'fr' => 'Yard', 'en' => 'Yard'],
            'symbol' => 'yd',
        ], $override));
    }

    private function create(array $override = [], ?User $actor = null): UnitOfMeasure
    {
        return app(CreateUnit::class)->handle($actor ?? $this->admin, $this->details($override));
    }

    private function reasonOf(array $override): string
    {
        try {
            $this->create($override);
        } catch (InvalidUnitDefinition $e) {
            return $e->context()['reason'];
        }

        $this->fail('Expected a refusal.');
    }

    public function test_it_adds_a_unit_that_is_never_a_base_unit(): void
    {
        $unit = $this->create();

        $saved = UnitOfMeasure::find($unit->id);

        $this->assertSame('yd', $saved->code);
        $this->assertSame('length', $saved->category);
        $this->assertSame('0.91440000', $saved->factor_to_base);
        $this->assertNull($saved->base_category);
        $this->assertFalse($saved->isBase());
        $this->assertSame('yd', $saved->symbol);
        $this->assertSame(['ar' => 'ياردة', 'en' => 'Yard', 'fr' => 'Yard'], $saved->names);
        $this->assertTrue($saved->is_active);
    }

    public function test_the_new_unit_converts_through_the_catalog_at_once(): void
    {
        $this->create();

        $converted = app(DatabaseUnitCatalog::class)->converter()
            ->convert(Quantity::of('10', new Unit('yd')), new Unit('m'));

        $this->assertSame('9.1440', $converted->value());
    }

    public function test_the_code_is_put_in_lower_case_and_labels_are_cleaned(): void
    {
        $unit = $this->create(['code' => ' YD2 ', 'names' => ['fr' => ' Yard ', 'ar' => ''], 'symbol' => ' yd ']);

        $this->assertSame('yd2', $unit->code);
        $this->assertSame(['fr' => 'Yard'], $unit->names);
        $this->assertSame('yd', $unit->symbol);
    }

    public function test_anyone_but_the_administrator_is_refused(): void
    {
        $before = UnitOfMeasure::count();

        try {
            $this->create(actor: User::factory()->create());
            $this->fail('Expected a refusal.');
        } catch (AuthorizationException) {
            $this->assertSame($before, UnitOfMeasure::count());
        }
    }

    public function test_a_code_that_exists_cannot_be_used_again_whatever_its_case(): void
    {
        $this->assertSame('duplicate', $this->reasonOf(['code' => 'cm']));
        $this->assertSame('duplicate', $this->reasonOf(['code' => 'M']));
    }

    public function test_the_factor_must_be_a_positive_number_with_at_most_eight_decimals(): void
    {
        foreach (['0', '0.00000000', '-1', 'abc', '1.123456789', ''] as $bad) {
            $this->assertSame('factor', $this->reasonOf(['factorToBase' => $bad]), $bad);
        }
    }

    public function test_the_labels_must_be_valid(): void
    {
        $this->assertSame('no_name', $this->reasonOf(['names' => []]));
        $this->assertSame('bad_symbol', $this->reasonOf(['symbol' => 'y d']));
        $this->assertSame('bad_symbol', $this->reasonOf(['symbol' => '']));
    }

    public function test_a_category_that_does_not_exist_is_refused(): void
    {
        $this->expectException(InvalidUnitDefinition::class);

        $this->create(['category' => 'weight']);
    }

    public function test_a_refused_unit_leaves_nothing_behind(): void
    {
        $before = UnitOfMeasure::count();

        try {
            $this->create(['factorToBase' => '0']);
        } catch (InvalidUnitDefinition) {
        }

        $this->assertSame($before, UnitOfMeasure::count());
    }

    public function test_the_creation_is_audited_with_who_did_it(): void
    {
        $this->actingAs($this->admin);

        $unit = $this->create();

        $log = AuditLog::forSubject($unit)->where('event', 'created')->sole();

        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('yd', $log->new_values['code']);
    }
}
