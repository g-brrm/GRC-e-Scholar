<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_bulk_runs', function (Blueprint $table) {
            $table->id();
            $table->string('batch_id')->nullable()->index();
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->string('workflow', 40)->index();
            $table->foreignId('academic_term_id')->nullable()->constrained('academic_terms')->nullOnDelete();
            $table->string('status', 20)->default('queued')->index();
            $table->unsignedInteger('requested_count')->default(0);
            $table->unsignedInteger('processed_count')->default(0);
            $table->unsignedInteger('approved_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->json('skipped_reasons')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_bulk_runs');
    }
};
