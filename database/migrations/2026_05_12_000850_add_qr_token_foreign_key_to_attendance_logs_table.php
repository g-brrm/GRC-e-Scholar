<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            ! Schema::hasTable('attendance_logs')
            || ! Schema::hasTable('qr_tokens')
            || ! Schema::hasColumn('attendance_logs', 'qr_token_id')
        ) {
            return;
        }

        $constraintExists = false;

        if (DB::getDriverName() === 'mysql') {
            $constraintExists = DB::table('information_schema.KEY_COLUMN_USAGE')
                ->where('TABLE_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', 'attendance_logs')
                ->where('COLUMN_NAME', 'qr_token_id')
                ->where('REFERENCED_TABLE_NAME', 'qr_tokens')
                ->exists();
        }

        if ($constraintExists) {
            return;
        }

        Schema::table('attendance_logs', function (Blueprint $table): void {
            $table->foreign('qr_token_id')
                ->references('id')
                ->on('qr_tokens')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('attendance_logs')) {
            return;
        }

        Schema::table('attendance_logs', function (Blueprint $table): void {
            if (Schema::hasColumn('attendance_logs', 'qr_token_id')) {
                $table->dropForeign(['qr_token_id']);
            }
        });
    }
};
