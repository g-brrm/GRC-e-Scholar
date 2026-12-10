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

                // MySQL caps identifiers at 64 chars; the default name is 66.
                $table->unique(
                    ['fellowship_schedule_id', 'pastor_id'],
                    'fellowship_schedule_pastor_unique'
                );
            });
        } else {
            $this->ensureUniqueIndex(
                'fellowship_schedule_pastor',
                ['fellowship_schedule_id', 'pastor_id'],
                'fellowship_schedule_pastor_unique'
            );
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

    /**
     * A failed ALTER can leave the table created without its unique key, so a
     * retried migration has to repair the constraint instead of skipping it.
     *
     * @param  array<int, string>  $columns
     */
    private function ensureUniqueIndex(string $table, array $columns, string $name): void
    {
        $exists = collect(Schema::getIndexes($table))->contains(
            fn (array $index): bool => ($index['unique'] ?? false) === true
                && ($index['columns'] ?? []) === $columns
        );

        if (! $exists) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $name): void {
                $blueprint->unique($columns, $name);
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
