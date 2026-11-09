<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('scholarship_override_decisions')) {
            return;
        }

        Schema::create('scholarship_override_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->foreignId('renewal_request_id')->nullable()->constrained('renewal_requests')->nullOnDelete();
            $table->foreignId('updating_application_id')->nullable()->constrained('updating_applications')->nullOnDelete();
            $table->string('decision_type', 80);
            $table->string('requirement_key')->nullable();
            $table->text('reason');
            $table->json('previous_state');
            $table->json('new_state');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_term_id', 'decision_type'], 'scholarship_overrides_term_type_index');
            $table->index(['renewal_request_id', 'decision_type'], 'scholarship_overrides_request_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_override_decisions');
    }
};
