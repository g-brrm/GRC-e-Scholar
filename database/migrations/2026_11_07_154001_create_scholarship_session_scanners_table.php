<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('scholarship_session_scanners')) {
            return;
        }

        Schema::create('scholarship_session_scanners', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scholarship_attendance_session_id');
            $table->foreign('scholarship_attendance_session_id', 'session_scanners_session_fk')
                ->references('id')
                ->on('scholarship_attendance_sessions')
                ->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['scholarship_attendance_session_id', 'user_id'], 'scholarship_session_scanners_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_session_scanners');
    }
};
