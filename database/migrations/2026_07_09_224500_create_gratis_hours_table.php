<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gratis_hours')) {
            return;
        }

        Schema::create('gratis_hours', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->decimal('hours', 8, 2);
            $table->text('description')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'academic_term_id'], 'gratis_hours_user_term_index');
            $table->index('verified_by');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('gratis_hours')) {
            Schema::drop('gratis_hours');
        }
    }
};
