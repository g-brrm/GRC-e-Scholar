<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('department_employee_assignments')) {
            return;
        }

        Schema::create('department_employee_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'department_id'], 'department_employee_assignments_user_department_unique');
            $table->index(['department_id', 'is_active'], 'department_employee_assignments_scope_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_employee_assignments');
    }
};
