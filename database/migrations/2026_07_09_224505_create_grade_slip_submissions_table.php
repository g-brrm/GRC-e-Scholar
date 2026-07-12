<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('grade_slip_submissions')) {
            return;
        }

        Schema::create('grade_slip_submissions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->date('submission_date');
            $table->string('file_path', 255)->nullable();
            $table->enum('status', ['pending', 'verified', 'rejected']);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'academic_term_id'], 'grade_slip_submissions_user_term_index');
            $table->index('verified_by');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('grade_slip_submissions')) {
            Schema::drop('grade_slip_submissions');
        }
    }
};
