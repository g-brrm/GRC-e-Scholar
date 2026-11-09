<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('caregroups')) {
            Schema::create('caregroups', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('fellowship_schedule_id')
                    ->constrained('fellowship_schedules')
                    ->restrictOnDelete();
                $table->string('name');
                $table->timestamps();

                $table->unique(['fellowship_schedule_id', 'name']);
            });
        }

        if (! Schema::hasTable('fellowship_schedule_pastor')) {
            Schema::create('fellowship_schedule_pastor', function (Blueprint $table): void {
                $table->foreignId('fellowship_schedule_id')
                    ->constrained('fellowship_schedules')
                    ->cascadeOnDelete();
                $table->foreignId('pastor_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['fellowship_schedule_id', 'pastor_id']);
            });
        }

        if (! Schema::hasTable('caregroup_leader')) {
            Schema::create('caregroup_leader', function (Blueprint $table): void {
                $table->foreignId('caregroup_id')
                    ->constrained('caregroups')
                    ->cascadeOnDelete();
                $table->foreignId('leader_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['caregroup_id', 'leader_id']);
            });
        }

        if (! Schema::hasTable('caregroup_student')) {
            Schema::create('caregroup_student', function (Blueprint $table): void {
                $table->foreignId('caregroup_id')
                    ->constrained('caregroups')
                    ->cascadeOnDelete();
                $table->foreignId('student_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['caregroup_id', 'student_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('caregroup_student');
        Schema::dropIfExists('caregroup_leader');
        Schema::dropIfExists('fellowship_schedule_pastor');
        Schema::dropIfExists('caregroups');
    }
};
