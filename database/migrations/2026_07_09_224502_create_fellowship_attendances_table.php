<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fellowship_attendances')) {
            return;
        }

        Schema::create('fellowship_attendances', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('fellowship_schedule_id')->constrained('fellowship_schedules')->cascadeOnDelete();
            $table->boolean('attended')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'fellowship_schedule_id'], 'fellowship_attendances_user_schedule_unique');
            $table->index(['user_id', 'fellowship_schedule_id'], 'fellowship_attendances_user_schedule_index');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('fellowship_attendances')) {
            Schema::drop('fellowship_attendances');
        }
    }
};
