<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('scholarship_cycles', 'auto_approve_updating')) {
            Schema::table('scholarship_cycles', function (Blueprint $table): void {
                $table->boolean('auto_approve_updating')->default(false);
            });
        }

        if (! Schema::hasColumn('updating_applications', 'attempt_number')) {
            Schema::table('updating_applications', function (Blueprint $table): void {
                $table->unsignedInteger('attempt_number')->default(1);
            });
        }

        if (! Schema::hasColumn('updating_applications', 'approval_source')) {
            Schema::table('updating_applications', function (Blueprint $table): void {
                $table->string('approval_source', 30)->nullable();
            });
        }

        if (! Schema::hasTable('updating_application_attempts')) {
            Schema::create('updating_application_attempts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('updating_application_id')
                    ->constrained('updating_applications')
                    ->cascadeOnDelete();
                $table->unsignedInteger('attempt_number');
                $table->string('status', 30);
                $table->timestamp('submitted_at')->nullable();
                $table->json('rule_snapshot')->nullable();
                $table->json('compliance_snapshot')->nullable();
                $table->string('decision_source', 30)->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();

                $table->unique(
                    ['updating_application_id', 'attempt_number'],
                    'updating_application_attempts_application_number_unique',
                );
            });
        }

        DB::table('updating_applications')->where('status', 'approved')
            ->whereNull('approval_source')->update(['approval_source' => 'manual']);

        DB::table('updating_applications')
            ->select([
                'id',
                'status',
                'submitted_at',
                'rule_snapshot',
                'evaluation_snapshot',
                'approval_source',
                'reviewed_by',
                'reviewed_at',
                'review_notes',
                'created_at',
                'updated_at',
            ])
            ->orderBy('id')
            ->chunkById(100, function ($applications): void {
                foreach ($applications as $application) {
                    $exists = DB::table('updating_application_attempts')
                        ->where('updating_application_id', $application->id)
                        ->where('attempt_number', 1)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    DB::table('updating_application_attempts')->insert([
                        'updating_application_id' => $application->id,
                        'attempt_number' => 1,
                        'status' => $application->status,
                        'submitted_at' => $application->submitted_at,
                        'rule_snapshot' => $application->rule_snapshot,
                        'compliance_snapshot' => $application->evaluation_snapshot,
                        'decision_source' => in_array($application->status, ['approved', 'rejected'], true)
                            ? ($application->approval_source ?? 'manual')
                            : null,
                        'reviewed_by' => $application->reviewed_by,
                        'reviewed_at' => $application->reviewed_at,
                        'review_notes' => $application->review_notes,
                        'created_at' => $application->created_at,
                        'updated_at' => $application->updated_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Keep attempt history and cycle settings if this migration is rolled back.
    }
};
