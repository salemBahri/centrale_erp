<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            // Names by language: {"ar": "...", "fr": "...", "en": "..."}; at least one.
            $table->json('names');
            // Deactivated, never deleted: work centers, employees and orders refer to them.
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('work_centers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->json('names');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_centers');
        Schema::dropIfExists('departments');
    }
};
