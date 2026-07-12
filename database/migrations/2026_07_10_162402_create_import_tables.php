<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('import_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role_name', 50);
            $table->string('original_filename', 255);
            $table->string('file_hash', 64)->nullable()->comment('SHA256 for duplicate detection');
            $table->unsignedMediumInteger('total_rows')->default(0);
            $table->unsignedMediumInteger('total_chunks')->default(0);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'], 20)
                ->default('pending');
            $table->unsignedMediumInteger('processed_chunks')->default(0);
            $table->unsignedMediumInteger('created_count')->default(0);
            $table->unsignedMediumInteger('updated_count')->default(0);
            $table->unsignedMediumInteger('skipped_count')->default(0);
            $table->unsignedMediumInteger('failed_count')->default(0);
            $table->json('aggregate_errors')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['file_hash', 'created_at']);
        });

        Schema::create('import_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_session_id')->constrained()->cascadeOnDelete();
            $table->unsignedMediumInteger('chunk_index');
            $table->longText('rows_json');
            $table->unsignedMediumInteger('total_rows')->default(0);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'], 20)
                ->default('pending');
            $table->unsignedMediumInteger('created_count')->default(0);
            $table->unsignedMediumInteger('updated_count')->default(0);
            $table->unsignedMediumInteger('skipped_count')->default(0);
            $table->unsignedMediumInteger('failed_count')->default(0);
            $table->json('errors')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('processing_started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->unique(['import_session_id', 'chunk_index']);
            $table->index(['import_session_id', 'status']);
        });

        Schema::create('import_errors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('import_chunk_id')->constrained()->cascadeOnDelete();
            $table->unsignedMediumInteger('row_number');
            $table->json('row_data')->nullable();
            $table->string('error_type', 30)->default('validation');
            $table->text('error_message');
            $table->timestamps();

            $table->index('import_session_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_errors');
        Schema::dropIfExists('import_chunks');
        Schema::dropIfExists('import_sessions');
    }
};
