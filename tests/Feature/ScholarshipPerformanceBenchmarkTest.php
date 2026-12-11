<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ScholarshipDashboard;
use App\Models\AcademicTerm;
use App\Models\FellowshipSchedule;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\ScholarshipReviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

if (env('RUN_SCHOLARSHIP_BENCHMARKS') === '1') {
    beforeEach(function (): void {
        $this->seed(RolesAndPermissionsSeeder::class);
    });

    foreach ([50, 100, 300, 500, 1000] as $size) {
        test("scholarship dashboard benchmark at {$size} scholars", function () use ($size): void {
            $term = AcademicTerm::active();
            $rules = ScholarshipRuleSet::createPublished(
                $term->id,
                ScholarshipApplicationPurpose::UpdatingMidterm->value,
                [
                    'gratis_required_hours' => 60,
                    'fellowship_required_count' => 4,
                    'caregroup_required_count' => 8,
                    'devotion_required_months' => 4,
                    'maximum_gwa' => 2.50,
                    'configuration' => ['approval_policy' => 'confirmed'],
                ],
            );
            $head = User::factory()->create(['name' => 'Benchmark Head']);
            assignTestPrimaryRole($head, 'scholarship_head');
            $students = User::factory()->count($size)->create();
            $studentIds = $students->modelKeys();
            $now = now();

            $studentRoleId = Role::query()
                ->where('name', 'student')
                ->where('guard_name', 'web')
                ->value('id');
            DB::table('model_has_roles')->insert(array_map(
                fn (int $id): array => [
                    'role_id' => $studentRoleId,
                    'model_type' => User::class,
                    'model_id' => $id,
                ],
                $studentIds,
            ));
            DB::table('academic_term_user')->insert(array_map(
                fn (int $id): array => [
                    'academic_term_id' => $term->id,
                    'user_id' => $id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $studentIds,
            ));

            $schedules = collect(range(1, 4))->map(fn (int $index): FellowshipSchedule => FellowshipSchedule::query()->create([
                'academic_term_id' => $term->id,
                'title' => 'Benchmark Fellowship '.$index,
                'scheduled_date' => today()->subDays($index),
            ]));

            $gratisRows = [];
            $fellowshipRows = [];
            $caregroupRows = [];
            $devotionRows = [];

            foreach ($studentIds as $index => $studentId) {
                $mode = ($index + 1) % 4;
                $timestamp = $now->toDateTimeString();
                $gratisRows[] = [
                    'user_id' => $studentId,
                    'academic_term_id' => $term->id,
                    'hours' => $mode === 1 ? 20 : 60,
                    'duty_type' => 'regular_duty',
                    'verified_at' => $mode === 1 ? null : $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($mode !== 1) {
                    foreach ($schedules as $schedule) {
                        $fellowshipRows[] = [
                            'user_id' => $studentId,
                            'fellowship_schedule_id' => $schedule->id,
                            'attended' => true,
                            'verified_at' => $mode === 2 ? null : $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    foreach (range(1, 8) as $meeting) {
                        $caregroupRows[] = [
                            'user_id' => $studentId,
                            'academic_term_id' => $term->id,
                            'meeting_date' => today()->subDays(20 + $meeting),
                            'attended' => true,
                            'verified_at' => $mode === 3 ? null : $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if (in_array($mode, [0, 2], true)) {
                    foreach (range(1, 4) as $month) {
                        $devotionRows[] = [
                            'user_id' => $studentId,
                            'academic_term_id' => $term->id,
                            'month_number' => $month,
                            'submission_date' => today(),
                            'status' => 'approved',
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                    }
                }
            }

            DB::table('gratis_hours')->insert($gratisRows);
            DB::table('fellowship_attendances')->insert($fellowshipRows);
            DB::table('caregroup_attendances')->insert($caregroupRows);
            DB::table('devotion_notebooks')->insert($devotionRows);

            $queries = 0;
            DB::listen(static function () use (&$queries): void {
                $queries++;
            });
            $start = hrtime(true);
            $startMemory = memory_get_usage(true);
            $component = Livewire::actingAs($head)->test(ScholarshipDashboard::class);
            $elapsedMs = round((hrtime(true) - $start) / 1e6, 2);
            $memoryMb = round((memory_get_usage(true) - $startMemory) / 1048576, 2);
            $expectedIncomplete = $size - intdiv($size, 4);

            $component->assertSet('incompleteCompliance', $expectedIncomplete);
            fwrite(STDOUT, 'SCHOLARSHIP_BENCHMARK '.json_encode([
                'scholars' => $size,
                'queries' => $queries,
                'milliseconds' => $elapsedMs,
                'memory_delta_mb' => $memoryMb,
                'peak_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
                'incomplete' => $expectedIncomplete,
                'rule_version' => $rules->version,
            ], JSON_THROW_ON_ERROR).PHP_EOL);
        })->group('scholarship-benchmark');
    }

    foreach ([50, 100, 300, 500, 1000] as $size) {
        test("bulk Updating approval benchmark at {$size} applications", function () use ($size): void {
            $term = AcademicTerm::active();
            $rules = ScholarshipRuleSet::createPublished(
                $term->id,
                ScholarshipApplicationPurpose::UpdatingMidterm->value,
                [
                    'gratis_required_hours' => 60,
                    'fellowship_required_count' => 4,
                    'caregroup_required_count' => 8,
                    'devotion_required_months' => 4,
                    'maximum_gwa' => 2.50,
                    'configuration' => ['approval_policy' => 'confirmed'],
                ],
            );
            $head = User::factory()->create(['name' => 'Bulk Benchmark Head']);
            assignTestPrimaryRole($head, 'scholarship_head');
            $students = User::factory()->count($size)->create();
            $now = now();
            $schedules = collect(range(1, 4))->map(fn (int $index): FellowshipSchedule => FellowshipSchedule::query()->create([
                'academic_term_id' => $term->id,
                'title' => 'Bulk Benchmark Fellowship '.$index,
                'scheduled_date' => today()->subDays($index),
            ]));
            $cycle = ScholarshipCycle::query()->create([
                'academic_term_id' => $term->id,
                'purpose' => ScholarshipApplicationPurpose::UpdatingMidterm->value,
                'opens_at' => now()->subDay(),
                'closes_at' => now()->addDay(),
                'is_active' => true,
            ]);
            $snapshot = [
                'purpose' => ScholarshipApplicationPurpose::UpdatingMidterm->value,
                'term_id' => $term->id,
                'rule_set' => $rules->snapshot(),
                'evaluated_at' => now()->toIso8601String(),
                'policy_pending' => false,
                'requirements_complete' => true,
                'requirements' => [],
            ];
            $applicationRows = [];
            $gratisRows = [];
            $fellowshipRows = [];
            $caregroupRows = [];
            $devotionRows = [];

            foreach ($students as $index => $student) {
                $isComplete = ($index + 1) % 4 === 0;
                $applicationRows[] = [
                    'user_id' => $student->id,
                    'academic_term_id' => $term->id,
                    'scholarship_cycle_id' => $cycle->id,
                    'scholarship_rule_set_id' => $rules->id,
                    'status' => 'pending_review',
                    'rule_snapshot' => json_encode($rules->snapshot(), JSON_THROW_ON_ERROR),
                    'evaluation_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
                    'submitted_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (! $isComplete) {
                    continue;
                }

                $gratisRows[] = [
                    'user_id' => $student->id,
                    'academic_term_id' => $term->id,
                    'hours' => 60,
                    'duty_type' => 'regular_duty',
                    'verified_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                foreach ($schedules as $schedule) {
                    $fellowshipRows[] = [
                        'user_id' => $student->id,
                        'fellowship_schedule_id' => $schedule->id,
                        'attended' => true,
                        'verified_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach (range(1, 8) as $meeting) {
                    $caregroupRows[] = [
                        'user_id' => $student->id,
                        'academic_term_id' => $term->id,
                        'meeting_date' => today()->subDays(20 + $meeting),
                        'attended' => true,
                        'verified_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach (range(1, 4) as $month) {
                    $devotionRows[] = [
                        'user_id' => $student->id,
                        'academic_term_id' => $term->id,
                        'month_number' => $month,
                        'submission_date' => today(),
                        'status' => 'approved',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            DB::table('updating_applications')->insert($applicationRows);
            DB::table('gratis_hours')->insert($gratisRows);
            DB::table('fellowship_attendances')->insert($fellowshipRows);
            DB::table('caregroup_attendances')->insert($caregroupRows);
            DB::table('devotion_notebooks')->insert($devotionRows);
            $applicationIds = UpdatingApplication::query()->orderBy('id')->pluck('id')->all();

            $queries = 0;
            DB::listen(static function () use (&$queries): void {
                $queries++;
            });
            $start = hrtime(true);
            $startMemory = memory_get_usage(true);
            $result = app(ScholarshipReviewService::class)->bulkApproveUpdating($applicationIds, $head);
            $elapsedMs = round((hrtime(true) - $start) / 1e6, 2);
            $memoryMb = round((memory_get_usage(true) - $startMemory) / 1048576, 2);
            $expectedApproved = intdiv($size, 4);

            expect($result['approved'])->toHaveCount($expectedApproved)
                ->and($result['skipped'])->toHaveCount($size - $expectedApproved);
            fwrite(STDOUT, 'SCHOLARSHIP_BULK_BENCHMARK '.json_encode([
                'applications' => $size,
                'queries' => $queries,
                'milliseconds' => $elapsedMs,
                'memory_delta_mb' => $memoryMb,
                'peak_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
                'approved' => $expectedApproved,
                'skipped' => $size - $expectedApproved,
            ], JSON_THROW_ON_ERROR).PHP_EOL);
        })->group('scholarship-benchmark');
    }
}
