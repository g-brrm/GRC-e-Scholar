<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\CaregroupAttendance;
use App\Models\Department;
use App\Services\DepartmentDirectory;
use App\Models\DevotionNotebook;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipScannerAssignment;
use App\Models\User;
use App\Services\StudentComplianceService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PresentationDemoSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'Presentation123!';

    /**
     * Seed isolated accounts and records for the presentation walkthrough.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('PresentationDemoSeeder is restricted to local and testing environments.');

            return;
        }

        $term = AcademicTerm::active();

        if ($term === null) {
            throw new RuntimeException('An active academic term is required before seeding presentation data.');
        }

        $this->assertPrerequisites();

        DB::transaction(function () use ($term): void {
            $department = Department::query()->where('code', 'SCHOLAR')->first()
                ?? app(DepartmentDirectory::class)->findByNameOrAlias('Scholarship Office');
            if ($department === null) {
                $department = Department::query()->create([
                    'name' => 'Scholar',
                    'code' => 'SCHOLAR',
                ]);
            }

            $admin = $this->upsertUser([
                'email' => 'demo.admin@grc-attendance.local',
                'user_code' => 'DEMO-ADM-001',
                'first_name' => 'Demo',
                'last_name' => 'Admin',
            ], 'admin', $department->id);

            $this->upsertUser([
                'email' => 'demo.operations@grc-attendance.local',
                'user_code' => 'DEMO-ADM-002',
                'first_name' => 'Demo Operations',
                'last_name' => 'Admin',
            ], 'admin', $department->id);

            $scholarshipHead = $this->upsertUser([
                'email' => 'demo.scholarship-head@grc-attendance.local',
                'user_code' => 'DEMO-SCH-001',
                'first_name' => 'Demo Scholarship',
                'last_name' => 'Head',
            ], 'admin', $department->id, null, 'scholar_head');

            $saScanner = $this->upsertUser([
                'email' => 'demo.scanner.sa@grc-attendance.local',
                'user_code' => 'DEMO-SCAN-001',
                'first_name' => 'Mia',
                'last_name' => 'Santos',
            ], 'employee', $department->id);

            $housekeepingScanner = $this->upsertUser([
                'email' => 'demo.scanner.housekeeping@grc-attendance.local',
                'user_code' => 'DEMO-SCAN-002',
                'first_name' => 'Paolo',
                'last_name' => 'Reyes',
            ], 'employee', $department->id);

            foreach ([
                [$saScanner, 'SA'],
                [$housekeepingScanner, 'Housekeeping'],
            ] as [$scanner, $area]) {
                ScholarshipScannerAssignment::query()->updateOrCreate(
                    [
                        'user_id' => $scanner->id,
                        'area' => $area,
                    ],
                    [
                        'assigned_by' => $scholarshipHead->id,
                        'permission_granted_by_assignment' => true,
                    ],
                );

                $scanner->givePermissionTo('attendance.terminal.use');
            }

            $students = [];

            foreach ([
                'primary' => [
                    'email' => 'demo.student.primary@grc-attendance.local',
                    'user_code' => 'DEMO-STU-001',
                    'first_name' => 'Alyssa Marie',
                    'last_name' => 'Cruz',
                    'year_level' => '4th Year',
                    'scholarship_type' => 'Institutional',
                ],
                'secondary' => [
                    'email' => 'demo.student.secondary@grc-attendance.local',
                    'user_code' => 'DEMO-STU-002',
                    'first_name' => 'Daniel Miguel',
                    'last_name' => 'Santos',
                    'year_level' => '3rd Year',
                    'scholarship_type' => 'MLALAF',
                ],
                'third' => [
                    'email' => 'demo.student.third@grc-attendance.local',
                    'user_code' => 'DEMO-STU-003',
                    'first_name' => 'Bianca Nicole',
                    'last_name' => 'Reyes',
                    'year_level' => '2nd Year',
                    'scholarship_type' => 'Academic Excellence',
                ],
                'fourth' => [
                    'email' => 'demo.student.fourth@grc-attendance.local',
                    'user_code' => 'DEMO-STU-004',
                    'first_name' => 'Carlo Luis',
                    'last_name' => 'Mendoza',
                    'year_level' => '1st Year',
                    'scholarship_type' => 'Student Assistant',
                ],
                'fifth' => [
                    'email' => 'demo.student.fifth@grc-attendance.local',
                    'user_code' => 'DEMO-STU-005',
                    'first_name' => 'Jasmine Faith',
                    'last_name' => 'Dela Cruz',
                    'year_level' => '4th Year',
                    'scholarship_type' => 'Institutional',
                ],
                'sixth' => [
                    'email' => 'demo.student.sixth@grc-attendance.local',
                    'user_code' => 'DEMO-STU-006',
                    'first_name' => 'Noel Gabriel',
                    'last_name' => 'Tan',
                    'year_level' => '3rd Year',
                    'scholarship_type' => 'MLALAF',
                ],
            ] as $key => $account) {
                $students[$key] = $this->upsertUser($account, 'student', $department->id, $term);
            }

            $attendanceBaseDate = Carbon::today('Asia/Manila');

            if ($term->ends_on !== null && $attendanceBaseDate->greaterThan($term->ends_on)) {
                $attendanceBaseDate = $term->ends_on->copy()->startOfDay()->subDay();
            }

            if ($term->starts_on !== null && $attendanceBaseDate->lessThan($term->starts_on)) {
                $attendanceBaseDate = $term->starts_on->copy()->startOfDay();
            }

            $this->upsertAttendanceLog(
                $students['primary'],
                $term,
                $saScanner,
                $attendanceBaseDate,
                8,
                17,
                3,
                AttendanceLog::STATUS_ON_TIME,
            );
            $this->upsertAttendanceLog(
                $students['secondary'],
                $term,
                $saScanner,
                $attendanceBaseDate,
                8,
                null,
                18,
                AttendanceLog::STATUS_LATE,
            );
            $this->upsertAttendanceLog(
                $students['third'],
                $term,
                $housekeepingScanner,
                $attendanceBaseDate->copy()->subDay(),
                8,
                17,
                2,
                AttendanceLog::STATUS_ON_TIME,
            );
            $this->upsertAttendanceLog(
                $students['fourth'],
                $term,
                $saScanner,
                $attendanceBaseDate->copy()->subDays(2),
                9,
                17,
                12,
                AttendanceLog::STATUS_LATE,
            );
            $this->upsertAttendanceLog(
                $students['fifth'],
                $term,
                $housekeepingScanner,
                $attendanceBaseDate->copy()->subDays(3),
                8,
                17,
                5,
                AttendanceLog::STATUS_ON_TIME,
            );

            $this->seedComplianceData($term, $admin, $students['primary'], $students['secondary']);

            $this->command?->info('Presentation demo data is ready.');
            $this->command?->line('Demo password for all new accounts: '.self::DEMO_PASSWORD);
            $this->command?->line('Admin: demo.admin@grc-attendance.local');
            $this->command?->line('Scanner: demo.scanner.sa@grc-attendance.local');
            $this->command?->line('Student: demo.student.primary@grc-attendance.local');
            $this->command?->line('Scanner assignments manager: demo.scholarship-head@grc-attendance.local');
        });
    }

    private function assertPrerequisites(): void
    {
        $requiredRoles = ['admin', 'employee', 'student'];
        $availableRoles = Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $requiredRoles)
            ->pluck('name');

        if ($availableRoles->count() !== count($requiredRoles)) {
            throw new RuntimeException('Run RolesAndPermissionsSeeder before PresentationDemoSeeder.');
        }

        if (! Permission::query()->where('name', 'attendance.terminal.use')->where('guard_name', 'web')->exists()) {
            throw new RuntimeException('The attendance.terminal.use permission is required before seeding presentation data.');
        }
    }

    /**
     * @param  array{email: string, user_code: string, first_name: string, last_name: string, middle_name?: string|null, year_level?: string, scholarship_type?: string}  $account
     */
    private function upsertUser(
        array $account,
        string $role,
        int $departmentId,
        ?AcademicTerm $term = null,
        ?string $scholarshipPosition = null,
    ): User {
        $user = User::query()->firstOrNew(['email' => $account['email']]);
        $isNew = ! $user->exists;

        $user->fill([
            'first_name' => $account['first_name'],
            'middle_name' => $account['middle_name'] ?? null,
            'last_name' => $account['last_name'],
            'name' => trim(implode(' ', array_filter([
                $account['first_name'],
                $account['middle_name'] ?? null,
                $account['last_name'],
            ]))),
            'user_code' => $account['user_code'],
            'department_id' => $departmentId,
            'status' => 'active',
            'added_academic_term_id' => $term?->id,
            'year_level' => $account['year_level'] ?? null,
            'scholarship_type' => $account['scholarship_type'] ?? null,
            'scholarship_position' => $scholarshipPosition,
        ]);

        if ($isNew) {
            $user->password = Hash::make(self::DEMO_PASSWORD);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'onboarding_completed_at' => now(),
            'password_decision_required' => false,
            'password_decision_made_at' => now(),
        ])->save();

        $user->syncRoles([$role]);

        if ($term !== null) {
            $user->academicTerms()->syncWithoutDetaching([$term->id]);
        }

        return $user->fresh();
    }

    private function upsertAttendanceLog(
        User $student,
        AcademicTerm $term,
        User $scanner,
        Carbon $date,
        int $timeInHour,
        ?int $timeOutHour,
        int $timeInMinute,
        string $status,
    ): void {
        $timeIn = $date->copy()->setTime($timeInHour, $timeInMinute);
        $timeOut = $timeOutHour === null ? null : $date->copy()->setTime($timeOutHour, 0);

        $attendanceLog = AttendanceLog::query()
            ->where('user_id', $student->id)
            ->where('academic_term_id', $term->id)
            ->whereDate('log_date', $date->toDateString())
            ->first() ?? new AttendanceLog([
                'user_id' => $student->id,
                'academic_term_id' => $term->id,
                'log_date' => $date->toDateString(),
            ]);

        $attendanceLog->fill([
            'time_in' => $timeIn,
            'time_out' => $timeOut,
            'status' => $status,
            'recorded_by' => $scanner->id,
            'method' => 'manual_id_entry',
            'scanner_user_id' => $scanner->id,
            'source_ip' => '127.0.0.1',
            'source_device' => 'Presentation Scanner Kiosk',
            'scanned_at' => $timeOut ?? $timeIn,
            'notes' => 'Presentation demo attendance record',
        ])->save();
    }

    private function seedComplianceData(
        AcademicTerm $term,
        User $reviewer,
        User $completeStudent,
        User $pendingStudent,
    ): void {
        $rules = app(StudentComplianceService::class)->currentRuleSet();
        $termEnd = $term->ends_on?->copy()->startOfDay()
            ?? Carbon::today('Asia/Manila')->addDays(7);

        foreach (range(1, $rules->fellowship_required_count) as $index) {
            $daysAgo = 7 * ($rules->fellowship_required_count - $index + 1);
            $schedule = FellowshipSchedule::query()->updateOrCreate(
                [
                    'academic_term_id' => $term->id,
                    'title' => 'Presentation Fellowship '.$index,
                ],
                [
                    'scheduled_date' => $termEnd->copy()->subDays($daysAgo)->toDateString(),
                    'start_time' => '18:00:00',
                    'end_time' => '20:00:00',
                    'location' => 'GRC Multi-purpose Hall',
                ],
            );

            FellowshipAttendance::query()->updateOrCreate(
                [
                    'user_id' => $completeStudent->id,
                    'fellowship_schedule_id' => $schedule->id,
                ],
                [
                    'attended' => true,
                    'verified_by' => $reviewer->id,
                    'verified_at' => $termEnd->copy()->subDays($daysAgo)->addHours(3),
                ],
            );

            if ($index <= min(2, $rules->fellowship_required_count)) {
                FellowshipAttendance::query()->updateOrCreate(
                    [
                        'user_id' => $pendingStudent->id,
                        'fellowship_schedule_id' => $schedule->id,
                    ],
                    [
                        'attended' => true,
                        'verified_by' => null,
                        'verified_at' => null,
                    ],
                );
            }
        }

        FellowshipSchedule::query()->updateOrCreate(
            [
                'academic_term_id' => $term->id,
                'title' => 'Presentation Fellowship - Upcoming',
            ],
            [
                'scheduled_date' => $termEnd->toDateString(),
                'start_time' => '18:00:00',
                'end_time' => '20:00:00',
                'location' => 'GRC Multi-purpose Hall',
            ],
        );

        foreach (range(1, $rules->caregroup_required_count) as $meeting) {
            $meetingDate = $termEnd->copy()->subDays($meeting)->toDateString();

            $this->upsertCaregroupAttendance(
                $completeStudent,
                $term,
                $meetingDate,
                $reviewer,
                $termEnd->copy()->subDays($meeting)->addHours(3),
            );

            if ($meeting <= min(3, $rules->caregroup_required_count)) {
                $this->upsertCaregroupAttendance(
                    $pendingStudent,
                    $term,
                    $meetingDate,
                    null,
                    null,
                );
            }
        }

        $gratisDutyCount = (int) ceil($rules->gratis_required_hours / 15);

        for ($duty = 1; $duty <= $gratisDutyCount; $duty++) {
            $hoursBeforeDuty = ($duty - 1) * 15;

            GratisHour::query()->updateOrCreate(
                [
                    'user_id' => $completeStudent->id,
                    'academic_term_id' => $term->id,
                    'description' => "Presentation demo duty {$duty}",
                ],
                [
                    'hours' => min(15, $rules->gratis_required_hours - $hoursBeforeDuty),
                    'duty_type' => 'regular_duty',
                    'verified_by' => $reviewer->id,
                    'verified_at' => $termEnd->copy()->subDays(5 - $duty)->addHours(3),
                ],
            );
        }

        for ($month = 1; $month <= $rules->devotion_required_months; $month++) {
            DevotionNotebook::query()->updateOrCreate(
                [
                    'user_id' => $completeStudent->id,
                    'academic_term_id' => $term->id,
                    'month_number' => $month,
                ],
                [
                    'submission_date' => $termEnd->copy()->subDays(12 - $month)->toDateString(),
                    'file_path' => null,
                    'status' => 'approved',
                    'rejection_reason' => null,
                    'verified_by' => $reviewer->id,
                    'verified_at' => $termEnd->copy()->subDays(10 - $month)->addHours(3),
                ],
            );
        }

        DevotionNotebook::query()->updateOrCreate(
            [
                'user_id' => $pendingStudent->id,
                'academic_term_id' => $term->id,
                'month_number' => 1,
            ],
            [
                'submission_date' => $termEnd->copy()->subDays(2)->toDateString(),
                'file_path' => null,
                'status' => 'pending',
                'rejection_reason' => null,
                'verified_by' => null,
                'verified_at' => null,
            ],
        );

        GradeSlipSubmission::query()->updateOrCreate(
            [
                'user_id' => $completeStudent->id,
                'academic_term_id' => $term->id,
            ],
            [
                'submission_date' => $termEnd->copy()->subDays(3)->toDateString(),
                'file_path' => null,
                'status' => 'verified',
                'verified_by' => $reviewer->id,
                'verified_at' => $termEnd->copy()->subDays(2)->addHours(3),
                'gwa' => 1.75,
                'notes' => 'Presentation demo grade slip record',
            ],
        );

        GradeSlipSubmission::query()->updateOrCreate(
            [
                'user_id' => $pendingStudent->id,
                'academic_term_id' => $term->id,
            ],
            [
                'submission_date' => $termEnd->copy()->subDay()->toDateString(),
                'file_path' => null,
                'status' => 'pending',
                'verified_by' => null,
                'verified_at' => null,
                'gwa' => 2.25,
                'notes' => 'Awaiting admin verification',
            ],
        );

        $opensAt = $term->starts_on?->copy()->startOfDay()
            ?? Carbon::today('Asia/Manila')->subDays(30);
        $closesAt = $term->ends_on?->copy()->endOfDay()
            ?? Carbon::today('Asia/Manila')->addDays(30);

        $renewalWindow = RenewalWindow::query()->updateOrCreate(
            [
                'academic_term_id' => $term->id,
                'opens_at' => $opensAt,
                'closes_at' => $closesAt,
            ],
            ['is_active' => true],
        );

        RenewalRequest::query()->updateOrCreate(
            [
                'user_id' => $completeStudent->id,
                'academic_term_id' => $term->id,
                'renewal_window_id' => $renewalWindow->id,
            ],
            [
                'status' => 'submitted',
                'selected_renewal_date' => $termEnd->toDateString(),
                'voucher' => 'DEMO-VOUCHER-001',
                'control_number' => 'DEMO-CTRL-001',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'notes' => 'Presentation demo renewal request',
            ],
        );
    }

    private function upsertCaregroupAttendance(
        User $student,
        AcademicTerm $term,
        string $meetingDate,
        ?User $reviewer,
        ?CarbonInterface $verifiedAt,
    ): void {
        $attendance = CaregroupAttendance::query()
            ->where('user_id', $student->id)
            ->where('academic_term_id', $term->id)
            ->whereDate('meeting_date', $meetingDate)
            ->first() ?? new CaregroupAttendance([
                'user_id' => $student->id,
                'academic_term_id' => $term->id,
                'meeting_date' => $meetingDate,
            ]);

        $attendance->fill([
            'attended' => true,
            'verified_by' => $reviewer?->id,
            'verified_at' => $verifiedAt,
        ])->save();
    }
}
