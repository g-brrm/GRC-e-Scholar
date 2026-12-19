<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('scholarship_student_documents')) {
            Schema::create('scholarship_student_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('academic_term_id')->constrained()->cascadeOnDelete();
                $table->string('type', 30);
                $table->string('provider', 40);
                $table->text('provider_key');
                $table->text('provider_metadata')->nullable();
                $table->string('original_name');
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size_bytes');
                $table->string('checksum', 128);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('uploaded_at');
                $table->string('source_type', 60)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->foreignId('previous_document_id')->nullable()
                    ->constrained('scholarship_student_documents')->nullOnDelete();
                $table->timestamps();

                $table->index(['user_id', 'academic_term_id', 'type'], 'student_docs_user_term_type_index');
                $table->index(['source_type', 'source_id'], 'student_docs_source_index');
            });
        }

        Schema::table('grade_slip_submissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('grade_slip_submissions', 'scholarship_student_document_id')) {
                $table->foreignId('scholarship_student_document_id')->nullable()
                    ->constrained('scholarship_student_documents')->nullOnDelete();
            }
        });

        Schema::table('renewal_documents', function (Blueprint $table): void {
            if (! Schema::hasColumn('renewal_documents', 'scholarship_student_document_id')) {
                $table->foreignId('scholarship_student_document_id')->nullable()
                    ->constrained('scholarship_student_documents')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('renewal_documents', 'scholarship_student_document_id')) {
            Schema::table('renewal_documents', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('scholarship_student_document_id');
            });
        }

        if (Schema::hasColumn('grade_slip_submissions', 'scholarship_student_document_id')) {
            Schema::table('grade_slip_submissions', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('scholarship_student_document_id');
            });
        }

        Schema::dropIfExists('scholarship_student_documents');
    }
};
