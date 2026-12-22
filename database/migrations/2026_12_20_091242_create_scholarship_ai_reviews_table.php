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
        Schema::create('scholarship_ai_reviews', function (Blueprint $table): void {
            $table->id();
            $table->string('reviewable_type', 120);
            $table->unsignedBigInteger('reviewable_id');
            $table->string('status', 20);
            $table->string('recommendation', 50)->nullable();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->json('reasons')->nullable();
            $table->text('summary')->nullable();
            $table->string('provider', 40);
            $table->string('model', 120);
            $table->string('schema_version', 20);
            $table->string('input_hash', 64);
            $table->json('response_payload')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['reviewable_type', 'reviewable_id'], 'scholarship_ai_reviews_target_index');
            $table->unique(
                ['reviewable_type', 'reviewable_id', 'input_hash'],
                'scholarship_ai_reviews_target_hash_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scholarship_ai_reviews');
    }
};
