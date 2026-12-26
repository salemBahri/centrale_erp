<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('payment_terms', 150)->nullable()->after('kind');
        });

        // One row per rating, never changed or deleted: the supplier's current rating is the latest row.
        Schema::create('supplier_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->string('note', 255)->nullable();
            $table->foreignId('rated_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['supplier_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_ratings');

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn('payment_terms');
        });
    }
};
