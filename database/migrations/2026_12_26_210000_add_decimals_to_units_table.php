<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Digits kept after the decimal point, per standard unit. */
    private const STANDARD = [
        'pce' => 0, 'm' => 3, 'ml' => 3, 'cm' => 1, 'mm' => 0,
        'm2' => 3, 'm3' => 3, 'l' => 3, 'kg' => 3, 'g' => 0,
    ];

    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            // Fixed scale of the quantities counted in this unit (0 to 6).
            $table->unsignedTinyInteger('decimals')->default(3)->after('factor_to_base');
        });

        foreach (self::STANDARD as $code => $decimals) {
            DB::table('units')->where('code', $code)->update(['decimals' => $decimals]);
        }
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn('decimals');
        });
    }
};
