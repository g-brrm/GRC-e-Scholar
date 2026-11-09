<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'scholarship_position')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('scholarship_position', 30)->nullable()->index()->after('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'scholarship_position')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropIndex(['scholarship_position']);
                $table->dropColumn('scholarship_position');
            });
        }
    }
};
