<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('devotion_verifications')) {
            return;
        }

        Schema::create('devotion_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->unsignedTinyInteger('month_number');
            $table->string('status', 20)->default('verified');
            $table->foreignId('verified_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at');
            $table->string('source', 30)->default('cell_leader');
            $table->string('source_file')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'academic_term_id', 'month_number'], 'devotion_verifications_user_term_month_unique');
            $table->index(['academic_term_id', 'status'], 'devotion_verifications_term_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devotion_verifications');
    }
};
