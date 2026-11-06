<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devotion_notebooks', function (Blueprint $table) {
            $table->tinyInteger('month_number')->unsigned()->after('academic_term_id');
            $table->string('file_path', 255)->nullable()->after('submission_date');
            $table->text('rejection_reason')->nullable()->after('verified_at');

            $table->unique(['user_id', 'academic_term_id', 'month_number'], 'devotion_notebooks_user_term_month_unique');
        });
    }

    public function down(): void
    {
        Schema::table('devotion_notebooks', function (Blueprint $table) {
            $table->dropUnique('devotion_notebooks_user_term_month_unique');
            $table->dropColumn(['month_number', 'file_path', 'rejection_reason']);
        });
    }
};
