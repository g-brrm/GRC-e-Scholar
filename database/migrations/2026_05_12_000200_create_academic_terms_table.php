<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('academic_terms')) {
            return;
        }

        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('academic_year_start');
            $table->unsignedSmallInteger('academic_year_end');
            $table->enum('semester', ['1st Semester', '2nd Semester', 'Summer']);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->unique(['academic_year_start', 'academic_year_end', 'semester'], 'academic_terms_unique_term');
            $table->index('is_active');
        });

        [$academicYearStart, $academicYearEnd, $semester] = $this->resolveDefaultTerm();
        $timestamp = Carbon::now();

        DB::table('academic_terms')->insert([
            'academic_year_start' => $academicYearStart,
            'academic_year_end' => $academicYearEnd,
            'semester' => $semester,
            'is_active' => true,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('academic_terms')) {
            Schema::drop('academic_terms');
        }
    }

    /**
     * @return array{0: int, 1: int, 2: string}
     */
    private function resolveDefaultTerm(): array
    {
        $now = Carbon::now();
        $year = (int) $now->year;
        $month = (int) $now->month;

        if ($month >= 8) {
            return [$year, $year + 1, '1st Semester'];
        }

        if ($month <= 5) {
            return [$year - 1, $year, '2nd Semester'];
        }

        return [$year - 1, $year, 'Summer'];
    }
};
