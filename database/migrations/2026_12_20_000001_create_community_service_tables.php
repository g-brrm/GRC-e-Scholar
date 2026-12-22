<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_service_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id');
            $table->foreign('student_id', 'community_service_assignments_student_fk')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
            $table->foreignId('academic_term_id');
            $table->foreign('academic_term_id', 'community_service_assignments_term_fk')
                ->references('id')
                ->on('academic_terms')
                ->cascadeOnDelete();
            $table->decimal('required_hours', 8, 2);
            $table->text('reason');
            $table->string('status', 20)->default('active');
            $table->foreignId('assigned_by')->nullable();
            $table->foreign('assigned_by', 'community_service_assignments_assigner_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'academic_term_id', 'status'], 'community_service_assignments_student_term_status_unique');
            $table->index(['academic_term_id', 'status'], 'community_service_assignments_term_status_index');
        });

        Schema::create('community_service_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_service_assignment_id');
            $table->foreign('community_service_assignment_id', 'community_service_sessions_assignment_fk')
                ->references('id')
                ->on('community_service_assignments')
                ->cascadeOnDelete();
            $table->dateTime('time_in');
            $table->dateTime('time_out')->nullable();
            $table->decimal('rendered_hours', 8, 2)->default(0);
            $table->string('status', 20)->default('open');
            $table->foreignId('time_in_scanner_id')->nullable();
            $table->foreign('time_in_scanner_id', 'community_service_sessions_time_in_scanner_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->foreignId('time_out_scanner_id')->nullable();
            $table->foreign('time_out_scanner_id', 'community_service_sessions_time_out_scanner_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->string('method', 30)->default('gratis_scanner');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['community_service_assignment_id', 'status'], 'community_service_sessions_assignment_status_index');
            $table->index(['time_in', 'status'], 'community_service_sessions_time_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_service_sessions');
        Schema::dropIfExists('community_service_assignments');
    }
};
