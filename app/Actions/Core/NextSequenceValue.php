<?php

namespace App\Actions\Core;

use Illuminate\Support\Facades\DB;

/**
 * Gives the next number of a named counter ("item:FAB" gives 1, 2, 3...).
 * The counter row is locked until the surrounding transaction ends, so two
 * requests can never get the same number. Called inside another transaction
 * it joins it: if that one is rolled back the number is not used up.
 */
final class NextSequenceValue
{
    public function handle(string $scope): int
    {
        return DB::transaction(static function () use ($scope): int {
            DB::table('number_sequences')->insertOrIgnore([
                'scope' => $scope,
                'last_value' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $current = (int) DB::table('number_sequences')
                ->where('scope', $scope)
                ->lockForUpdate()
                ->value('last_value');

            $next = $current + 1;

            DB::table('number_sequences')
                ->where('scope', $scope)
                ->update(['last_value' => $next, 'updated_at' => now()]);

            return $next;
        });
    }
}
