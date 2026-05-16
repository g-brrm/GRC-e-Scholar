<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('attendance_logs')) {
            return;
        }

        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
            $table->date('log_date');
            $table->dateTime('time_in')->nullable();
            $table->dateTime('time_out')->nullable();
            $table->string('status')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('method')->default('manual_entry');
            $table->foreignId('scanner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_ip', 45)->nullable();
            $table->string('source_device')->nullable();
            $table->dateTime('scanned_at')->nullable();
            $table->unsignedBigInteger('qr_token_id')->nullable();
            $table->string('override_reason')->nullable();
            $table->text('notes')->nullable();
            $table->string('last_scan_hash', 64)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'academic_term_id', 'log_date'], 'attendance_logs_user_term_date_unique');
            $table->index(['academic_term_id', 'log_date'], 'attendance_logs_term_log_date_index');
            $table->index('log_date');
            $table->index('method');
            $table->index('scanner_user_id');
            $table->index('qr_token_id');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('attendance_logs')) {
            Schema::drop('attendance_logs');
        }
    }
};
