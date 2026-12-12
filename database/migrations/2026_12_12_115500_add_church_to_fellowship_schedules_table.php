<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fellowship_schedules') && ! Schema::hasColumn('fellowship_schedules', 'church')) {
            Schema::table('fellowship_schedules', function (Blueprint $table): void {
                $table->string('church', 100)->nullable()->after('location');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fellowship_schedules') && Schema::hasColumn('fellowship_schedules', 'church')) {
            Schema::table('fellowship_schedules', function (Blueprint $table): void {
                $table->dropColumn('church');
            });
        }
    }
};
