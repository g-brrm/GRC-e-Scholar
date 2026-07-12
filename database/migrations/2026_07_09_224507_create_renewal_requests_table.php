<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('renewal_requests')) {
            return;
        }

        Schema::create('renewal_requests', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->foreignId('renewal_window_id')->constrained('renewal_windows')->cascadeOnDelete();
            $table->enum('status', ['draft', 'submitted', 'approved', 'rejected']);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'academic_term_id'], 'renewal_requests_user_term_index');
            $table->index('reviewed_by');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('renewal_requests')) {
            Schema::drop('renewal_requests');
        }
    }
};
