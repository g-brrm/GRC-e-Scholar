<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->ensureNoDuplicates('grade_slip_submissions', 'grade slip submissions');
        $this->ensureNoDuplicates('renewal_requests', 'renewal requests');

        Schema::table('grade_slip_submissions', function (Blueprint $table): void {
            $table->unique(
                ['user_id', 'academic_term_id'],
                'grade_slip_submissions_user_term_unique',
            );
            $table->dropIndex('grade_slip_submissions_user_term_index');
        });

        Schema::table('renewal_requests', function (Blueprint $table): void {
            $table->unique(
                ['user_id', 'academic_term_id'],
                'renewal_requests_user_term_unique',
            );
            $table->dropIndex('renewal_requests_user_term_index');
        });
    }

    public function down(): void
    {
        Schema::table('grade_slip_submissions', function (Blueprint $table): void {
            $table->dropUnique('grade_slip_submissions_user_term_unique');
            $table->index(
                ['user_id', 'academic_term_id'],
                'grade_slip_submissions_user_term_index',
            );
        });

        Schema::table('renewal_requests', function (Blueprint $table): void {
            $table->dropUnique('renewal_requests_user_term_unique');
            $table->index(
                ['user_id', 'academic_term_id'],
                'renewal_requests_user_term_index',
            );
        });
    }

    private function ensureNoDuplicates(string $table, string $label): void
    {
        $hasDuplicates = DB::table($table)
            ->select(['user_id', 'academic_term_id'])
            ->groupBy(['user_id', 'academic_term_id'])
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException(
                "Cannot add the student-term unique index: duplicate {$label} exist. Resolve duplicates before migrating.",
            );
        }
    }
};
