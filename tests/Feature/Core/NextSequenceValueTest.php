<?php

namespace Tests\Feature\Core;

use App\Actions\Core\NextSequenceValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class NextSequenceValueTest extends TestCase
{
    use RefreshDatabase;

    private function next(string $scope): int
    {
        return app(NextSequenceValue::class)->handle($scope);
    }

    public function test_numbers_start_at_one_and_go_up_by_one(): void
    {
        $this->assertSame(1, $this->next('item:FAB'));
        $this->assertSame(2, $this->next('item:FAB'));
        $this->assertSame(3, $this->next('item:FAB'));
    }

    public function test_each_scope_counts_on_its_own(): void
    {
        $this->assertSame(1, $this->next('item:FAB'));
        $this->assertSame(1, $this->next('item:MAT'));
        $this->assertSame(2, $this->next('item:FAB'));
        $this->assertSame(2, $this->next('item:MAT'));
    }

    public function test_the_last_number_is_stored(): void
    {
        $this->next('item:FAB');
        $this->next('item:FAB');

        $this->assertSame(2, (int) DB::table('number_sequences')->where('scope', 'item:FAB')->value('last_value'));
        $this->assertSame(1, DB::table('number_sequences')->count());
    }

    public function test_a_number_is_not_used_up_when_the_surrounding_work_is_rolled_back(): void
    {
        try {
            DB::transaction(function () {
                $this->assertSame(1, $this->next('item:FAB'));

                throw new RuntimeException('the rest of the work failed');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(1, $this->next('item:FAB'));
    }

    public function test_a_scope_is_unique_in_the_database(): void
    {
        $this->next('item:FAB');

        $this->assertSame(1, DB::table('number_sequences')->where('scope', 'item:FAB')->count());
    }
}
