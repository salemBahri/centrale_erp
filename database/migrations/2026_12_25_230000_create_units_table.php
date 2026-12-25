<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('category', 16)->index();
            // 1 unit = factor_to_base units of the base unit of its category.
            $table->decimal('factor_to_base', 18, 8);
            // Set to the category name on the base unit, null elsewhere.
            // Unique, so a category can never have two base units.
            $table->string('base_category', 16)->nullable()->unique();
            $table->string('symbol', 16);
            $table->json('names');
            // Units are deactivated, never deleted: history refers to them.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
