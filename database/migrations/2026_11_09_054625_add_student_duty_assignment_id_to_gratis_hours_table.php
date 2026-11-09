<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('gratis_hours', function (Blueprint $table): void {
            $table->foreignId('student_duty_assignment_id')
                ->nullable()
                ->after('academic_term_id')
                ->constrained('student_duty_assignments')
                ->nullOnDelete();

            $table->index(['student_duty_assignment_id', 'verified_at'], 'gratis_hours_assignment_verified_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gratis_hours', function (Blueprint $table): void {
            $table->dropIndex('gratis_hours_assignment_verified_index');
            $table->dropConstrainedForeignId('student_duty_assignment_id');
        });
    }
};
