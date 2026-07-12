<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('renewal_windows')) {
            return;
        }

        Schema::create('renewal_windows', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['academic_term_id', 'is_active'], 'renewal_windows_term_active_index');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('renewal_windows')) {
            Schema::drop('renewal_windows');
        }
    }
};
