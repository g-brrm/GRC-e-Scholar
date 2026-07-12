<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'year_level')) {
                $table->string('year_level', 20)->nullable()->after('status');
            }

            if (! Schema::hasColumn('users', 'scholarship_type')) {
                $table->string('scholarship_type', 100)->nullable()->after('year_level');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['year_level', 'scholarship_type']);
        });
    }
};
