<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('renewal_document_versions')) {
            Schema::create('renewal_document_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('renewal_document_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('version_number');
                $table->foreignId('scholarship_student_document_id')->nullable()
                    ->constrained('scholarship_student_documents', 'id', 'renewal_doc_versions_student_doc_fk')
                    ->nullOnDelete();
                $table->string('status', 30);
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();

                $table->unique(['renewal_document_id', 'version_number'], 'renewal_doc_versions_number_unique');
            });
        }

        if (! Schema::hasTable('renewal_request_attempts')) {
            Schema::create('renewal_request_attempts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('renewal_request_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('attempt_number');
                $table->string('status', 30);
                $table->timestamp('submitted_at')->nullable();
                $table->json('rule_snapshot')->nullable();
                $table->json('compliance_snapshot')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();

                $table->unique(['renewal_request_id', 'attempt_number'], 'renewal_attempts_number_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('renewal_request_attempts');
        Schema::dropIfExists('renewal_document_versions');
    }
};
