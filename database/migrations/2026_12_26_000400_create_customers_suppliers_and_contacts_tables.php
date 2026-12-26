<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Customers and suppliers are two lists with the same columns.
        foreach (['customers', 'suppliers'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('code', 24)->unique();
                $table->string('name', 150)->index();
                $table->string('kind', 16);
                $table->string('phone', 30)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('address_line', 150)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('governorate', 100)->nullable();
                $table->string('country', 2)->nullable();
                $table->string('tax_id', 30)->nullable()->index();
                $table->text('notes')->nullable();
                // Deactivated, never deleted: documents and payments refer to them.
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            // The customer or supplier this person belongs to.
            $table->string('contactable_type', 120);
            $table->unsignedBigInteger('contactable_id');
            $table->string('name', 150);
            $table->string('role', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['contactable_type', 'contactable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('customers');
    }
};
