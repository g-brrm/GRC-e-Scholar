<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('renewal_requests') || DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE renewal_requests MODIFY status VARCHAR(30) NOT NULL DEFAULT 'draft'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('renewal_requests') || DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE renewal_requests MODIFY status ENUM('draft','submitted','pending_review','approved','rejected') NOT NULL DEFAULT 'draft'");
    }
};
