<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('name', 150)->index();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            // Optional: the account this person signs in with. One account, one employee.
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('phone', 30)->nullable();
            $table->string('job_title', 100)->nullable();
            // Deactivated, never deleted: work records will refer to them.
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // Reference data for the manufacturing orders that come later (M1).
        Schema::create('operations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->json('names');
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('default_work_center_id')->nullable()->constrained('work_centers')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations');
        Schema::dropIfExists('employees');
    }
};
