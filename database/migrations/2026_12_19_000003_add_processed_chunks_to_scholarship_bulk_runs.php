<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('scholarship_bulk_runs', 'processed_chunks')) {
            Schema::table('scholarship_bulk_runs', function (Blueprint $table): void {
                $table->json('processed_chunks')->nullable()->after('skipped_reasons');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('scholarship_bulk_runs', 'processed_chunks')) {
            Schema::table('scholarship_bulk_runs', function (Blueprint $table): void {
                $table->dropColumn('processed_chunks');
            });
        }
    }
};
