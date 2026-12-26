<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // How the customer came to us, and the advance asked by default (copied to a quote, never a live link).
            $table->string('sales_channel', 16)->nullable()->after('kind');
            $table->string('advance_type', 12)->default('none')->after('sales_channel');
            $table->decimal('advance_value', 15, 3)->nullable()->after('advance_type');
            $table->index('phone');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->index('phone');
        });

        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('kind', 16);
            $table->string('label', 100)->nullable();
            $table->string('address_line', 150);
            $table->string('city', 100)->nullable();
            $table->string('governorate', 100)->nullable();
            $table->string('country', 2)->nullable();
            $table->boolean('is_default')->default(false);
            // Switched off, never deleted: quotes and deliveries refer to them.
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['customer_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropIndex(['phone']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn(['sales_channel', 'advance_type', 'advance_value']);
        });
    }
};
