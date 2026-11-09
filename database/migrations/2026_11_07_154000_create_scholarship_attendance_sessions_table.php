<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('scholarship_attendance_sessions')) {
            return;
        }

        Schema::create('scholarship_attendance_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->foreignId('fellowship_schedule_id')->nullable();
            $table->foreign('fellowship_schedule_id', 'scholarship_sessions_fellowship_fk')
                ->references('id')
                ->on('fellowship_schedules')
                ->nullOnDelete();
            $table->string('context', 20);
            $table->string('title');
            $table->date('meeting_date')->nullable();
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->string('status', 20)->default('open');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_term_id', 'context', 'status'], 'scholarship_sessions_scope_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_attendance_sessions');
    }
};
