<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('updating_applications')) {
            return;
        }

        Schema::create('updating_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->foreignId('scholarship_cycle_id')->constrained('scholarship_cycles')->cascadeOnDelete();
            $table->foreignId('scholarship_rule_set_id')->constrained('scholarship_rule_sets')->restrictOnDelete();
            $table->string('status', 30)->default('pending_review');
            $table->json('rule_snapshot');
            $table->json('evaluation_snapshot');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'scholarship_cycle_id'], 'updating_applications_user_cycle_unique');
            $table->index(['academic_term_id', 'status'], 'updating_applications_term_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('updating_applications');
    }
};
