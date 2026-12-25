<?php

namespace Tests\Feature\Core;

use App\Domain\Shared\Exceptions\IncompatibleUnits;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\StandardUnits;
use App\Domain\Shared\Quantity\Unit;
use App\Models\AuditLog;
use App\Models\Core\UnitOfMeasure;
use App\Support\Units\DatabaseUnitCatalog;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UnitsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitsSeederTest extends TestCase
{
    use RefreshDatabase;

    private function convertCm(string $value = '150'): string
    {
        return app(DatabaseUnitCatalog::class)->converter()
            ->convert(Quantity::of($value, new Unit('cm')), new Unit('m'))
            ->value();
    }

    public function test_it_creates_every_standard_unit(): void
    {
        $this->seed(UnitsSeeder::class);

        $expected = array_map(fn ($d) => $d->unit->code, StandardUnits::all());
        $actual = UnitOfMeasure::orderBy('id')->pluck('code')->all();

        $this->assertSame($expected, $actual);
    }

    public function test_the_display_data_covers_exactly_the_standard_units(): void
    {
        $standard = array_map(fn ($d) => $d->unit->code, StandardUnits::all());
        $display = array_keys(UnitsSeeder::DISPLAY);
        sort($standard);
        sort($display);

        $this->assertSame($standard, $display);
    }

    public function test_every_unit_has_a_symbol_and_a_name_in_each_language(): void
    {
        $this->seed(UnitsSeeder::class);

        foreach (UnitOfMeasure::all() as $unit) {
            $this->assertNotSame('', trim($unit->symbol), $unit->code);

            foreach (['ar', 'fr', 'en'] as $locale) {
                $this->assertNotSame('', trim($unit->names[$locale] ?? ''), "{$unit->code} {$locale}");
            }
        }
    }

    public function test_the_metre_and_the_linear_metre_are_separate_rows_with_the_same_factor(): void
    {
        $this->seed(UnitsSeeder::class);

        $m = UnitOfMeasure::where('code', 'm')->sole();
        $ml = UnitOfMeasure::where('code', 'ml')->sole();

        $this->assertTrue($m->isBase());
        $this->assertFalse($ml->isBase());
        $this->assertSame('1.00000000', $m->factor_to_base);
        $this->assertSame('1.00000000', $ml->factor_to_base);
        $this->assertSame('length', $ml->category);
    }

    public function test_running_it_twice_does_not_duplicate(): void
    {
        $this->seed(UnitsSeeder::class);
        $this->seed(UnitsSeeder::class);

        $this->assertSame(count(StandardUnits::all()), UnitOfMeasure::count());
    }

    public function test_it_never_touches_a_unit_that_already_exists(): void
    {
        $this->seed(UnitsSeeder::class);

        UnitOfMeasure::where('code', 'cm')->first()->update([
            'names' => ['ar' => 'سم', 'fr' => 'cm', 'en' => 'cm'],
            'is_active' => false,
        ]);

        $this->seed(UnitsSeeder::class);

        $cm = UnitOfMeasure::where('code', 'cm')->sole();
        $this->assertSame('سم', $cm->names['ar']);
        $this->assertFalse($cm->is_active);
    }

    public function test_the_database_seeder_creates_the_units_too(): void
    {
        config(['rabt.admin' => ['name' => 'Chef', 'email' => 'admin@rabt.test', 'password' => 'a-long-passphrase-123']]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(count(StandardUnits::all()), UnitOfMeasure::count());
    }

    public function test_the_catalog_read_from_the_database_converts_units(): void
    {
        $this->seed(UnitsSeeder::class);

        $this->assertSame('1.5000', $this->convertCm());
    }

    public function test_the_catalog_from_the_database_keeps_categories_apart(): void
    {
        $this->seed(UnitsSeeder::class);

        $this->expectException(IncompatibleUnits::class);

        app(DatabaseUnitCatalog::class)->converter()
            ->convert(Quantity::of('1', new Unit('kg')), new Unit('m'));
    }

    public function test_a_deactivated_unit_still_converts_old_quantities(): void
    {
        $this->seed(UnitsSeeder::class);

        UnitOfMeasure::where('code', 'cm')->first()->update(['is_active' => false]);

        $this->assertSame('1.5000', $this->convertCm());
    }

    public function test_changing_a_unit_refreshes_the_cached_catalog(): void
    {
        $this->seed(UnitsSeeder::class);

        $this->assertSame('1.5000', $this->convertCm());

        UnitOfMeasure::where('code', 'cm')->first()->update(['factor_to_base' => '0.02']);

        $this->assertSame('3.0000', $this->convertCm());
    }

    public function test_a_category_cannot_get_a_second_base_unit(): void
    {
        $this->seed(UnitsSeeder::class);

        $this->expectException(QueryException::class);

        UnitOfMeasure::create([
            'code' => 'yd',
            'category' => 'length',
            'factor_to_base' => '0.9144',
            'base_category' => 'length',
            'symbol' => 'yd',
            'names' => ['ar' => 'ياردة', 'fr' => 'Yard', 'en' => 'Yard'],
        ]);
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $this->seed(UnitsSeeder::class);

        $this->expectException(QueryException::class);

        UnitOfMeasure::create([
            'code' => 'cm',
            'category' => 'length',
            'factor_to_base' => '0.01',
            'symbol' => 'cm',
            'names' => ['ar' => 'x', 'fr' => 'x', 'en' => 'x'],
        ]);
    }

    public function test_a_change_to_a_unit_is_audited(): void
    {
        $this->seed(UnitsSeeder::class);
        $unit = UnitOfMeasure::where('code', 'm')->sole();

        $unit->update(['symbol' => 'mtr']);

        $log = AuditLog::forSubject($unit)->where('event', 'updated')->sole();

        $this->assertSame(['symbol' => 'm'], $log->old_values);
        $this->assertSame(['symbol' => 'mtr'], $log->new_values);
    }
}
