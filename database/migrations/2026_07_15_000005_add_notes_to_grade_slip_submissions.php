<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('grade_slip_submissions')) {
            return;
        }

        if (Schema::hasColumn('grade_slip_submissions', 'notes')) {
            return;
        }

        Schema::table('grade_slip_submissions', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('gwa');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('grade_slip_submissions')) {
            return;
        }

        if (! Schema::hasColumn('grade_slip_submissions', 'notes')) {
            return;
        }

        Schema::table('grade_slip_submissions', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
