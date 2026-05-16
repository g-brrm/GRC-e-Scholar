<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('attendance_logs')) {
            return;
        }

        Schema::table('attendance_logs', function (Blueprint $table) {
            $table->index('created_at', 'attendance_logs_created_at_idx');
            $table->index(['academic_term_id', 'created_at', 'id'], 'attendance_logs_term_created_id_idx');
            $table->index(['academic_term_id', 'log_date', 'updated_at', 'id'], 'attendance_logs_term_log_updated_id_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('attendance_logs')) {
            return;
        }

        Schema::table('attendance_logs', function (Blueprint $table) {
            $table->dropIndex('attendance_logs_created_at_idx');
            $table->dropIndex('attendance_logs_term_created_id_idx');
            $table->dropIndex('attendance_logs_term_log_updated_id_idx');
        });
    }
};
