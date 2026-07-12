<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fellowship_schedules')) {
            return;
        }

        Schema::create('fellowship_schedules', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->string('title', 255);
            $table->date('scheduled_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('location', 255)->nullable();
            $table->timestamps();

            $table->index(['scheduled_date']);
            $table->index(['academic_term_id', 'scheduled_date'], 'fellowship_schedules_term_date_index');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('fellowship_schedules')) {
            Schema::drop('fellowship_schedules');
        }
    }
};
