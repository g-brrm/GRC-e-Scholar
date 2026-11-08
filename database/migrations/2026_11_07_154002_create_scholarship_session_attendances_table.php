<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('scholarship_session_attendances')) {
            return;
        }

        Schema::create('scholarship_session_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scholarship_attendance_session_id');
            $table->foreign('scholarship_attendance_session_id', 'session_attendances_session_fk')
                ->references('id')
                ->on('scholarship_attendance_sessions')
                ->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('scanned_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('scanned_at');
            $table->timestamps();

            $table->unique(['scholarship_attendance_session_id', 'user_id'], 'scholarship_session_attendance_unique');
            $table->index(['user_id', 'scanned_at'], 'scholarship_session_attendance_user_time_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_session_attendances');
    }
};
