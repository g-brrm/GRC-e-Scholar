<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('devotion_notebooks')) {
            return;
        }

        Schema::create('devotion_notebooks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->date('submission_date');
            $table->enum('status', ['pending', 'approved', 'rejected']);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'academic_term_id'], 'devotion_notebooks_user_term_index');
            $table->index('verified_by');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('devotion_notebooks')) {
            Schema::drop('devotion_notebooks');
        }
    }
};
