<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('scholarship_cycles')) {
            return;
        }

        Schema::create('scholarship_cycles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->foreignId('renewal_window_id')->nullable()->constrained('renewal_windows')->nullOnDelete();
            $table->string('purpose', 40);
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_term_id', 'purpose', 'is_active'], 'scholarship_cycles_scope_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_cycles');
    }
};
