<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('type', 24)->index();
            // The unit the stock is counted in. Units are never deleted.
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            // Names by language: {"ar": "...", "fr": "...", "en": "..."}; at least one.
            $table->json('names');
            $table->boolean('can_be_purchased')->default(false);
            $table->boolean('can_be_sold')->default(false);
            $table->boolean('tracks_stock')->default(true);
            $table->decimal('sale_price', 15, 3)->nullable();
            $table->decimal('standard_cost', 15, 3)->nullable();
            // Items are deactivated, never deleted: documents and stock refer to them.
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
