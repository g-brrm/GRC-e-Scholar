<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('renewal_documents')) {
            return;
        }

        Schema::create('renewal_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('renewal_request_id')->constrained('renewal_requests')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 128);
            $table->string('provider', 40);
            $table->text('provider_key');
            $table->text('provider_metadata')->nullable();
            $table->string('status', 30)->default('pending');
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->unique(['renewal_request_id', 'type'], 'renewal_documents_request_type_unique');
            $table->index(['type', 'status'], 'renewal_documents_type_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renewal_documents');
    }
};
