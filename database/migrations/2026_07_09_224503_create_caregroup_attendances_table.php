<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('caregroup_attendances')) {
            return;
        }

        Schema::create('caregroup_attendances', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->date('meeting_date');
            $table->boolean('attended')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'meeting_date'], 'caregroup_attendances_user_date_unique');
            $table->index(['user_id', 'academic_term_id'], 'caregroup_attendances_user_term_index');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('caregroup_attendances')) {
            Schema::drop('caregroup_attendances');
        }
    }
};
