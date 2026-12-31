<?php

namespace Database\Seeders;

use App\Enums\ScholarshipApplicationPurpose;
use App\Enums\TeamRole;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Caregroup;
use App\Models\CaregroupAttendance;
use App\Models\Department;
use App\Models\DepartmentEmployeeAssignment;
use App\Models\DevotionNotebook;
use App\Models\DevotionVerification;
use App\Models\EmailOtp;
use App\Models\EmployeeDutySchedule;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\ImportChunk;
use App\Models\ImportError;
use App\Models\ImportSession;
use App\Models\QrToken;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipAttendanceSession;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipOverrideDecision;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipScannerAssignment;
use App\Models\ScholarshipSessionAttendance;
use App\Models\ScholarshipSessionScanner;
use App\Models\ScholarshipVoucher;
use App\Models\ScholarshipVoucherIssue;
use App\Models\StudentDutyAssignment;
use App\Models\StudentDutyBatch;
use App\Models\SystemSetting;
use App\Models\Team;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\StudentComplianceService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;

/**
 * Fills every module with sample data.
 *
 * Names are never invented: scholars come straight out of the scholar roster
 * (users holding the student role), and staff come from the accounts that
 * already hold each role. The only rows created are the ones a module needs.
 *
 * Safe to re-run: every row is upserted on a natural key.
 */
class DummyDataSeeder extends Seeder
{
    /** How many scholars from the roster get sample records. */
    private const ROSTER_SIZE = 12;

    private const PASSWORD = 'DummyData123!';

    private const DOMAIN = 'dummy.local';

    /** @var array<int, User> */
    private array $roster = [];

    private AcademicTerm $term;

    private User $head;

    private User $assistant;

    private User $departmentHead;

    private User $employee;

    private User $pastor;

    private User $cellLeader;

    private User $scanner;

    private Department $scholarshipOffice;

    private ScholarshipRuleSet $updatingRules;

    private ScholarshipRuleSet $renewalRules;

    private RenewalWindow $renewalWindow;

    private ScholarshipCycle $updatingCycle;

    private ScholarshipCycle $renewalCycle;

    private CarbonImmutable $termStart;

    private CarbonImmutable $termEnd;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DummyDataSeeder is restricted to local and testing environments.');

            return;
        }

        $this->assertPrerequisites();

        DB::transaction(function (): void {
            $this->seedTerm();
            $this->resolveRoster();
            $this->purgeInventedAccounts();
            $this->seedDepartments();
            $this->resolveStaff();
            $this->seedTeams();
            $this->seedDepartmentAssignments();
            $this->seedQrTokens();
            $this->seedAttendanceLogs();
            $this->seedFellowshipStructure();
            $this->seedComplianceEvidence();
            $this->seedDutySchedules();
            $this->seedScholarshipCycles();
            $this->seedUpdatingApplications();
            $this->seedRenewalRequests();
            $this->seedScholarshipSessions();
            $this->seedImportBatch();
            $this->seedSystemSettings();
            $this->seedAuditLogs();
            $this->seedEmailOtps();
        });

        $this->command?->info('Sample data ready across all modules.');
        $this->command?->line('Scholars used from the roster: '.count($this->roster));
        $this->command?->line('Head: '.$this->labelFor($this->head));
        $this->command?->line('Assistant: '.$this->labelFor($this->assistant));
        $this->command?->line('Scanner: '.$this->labelFor($this->scanner));
        $this->command?->line('Pastor: '.$this->labelFor($this->pastor));
        $this->command?->line('Cell leader: '.$this->labelFor($this->cellLeader));

        foreach (array_slice($this->roster, 0, 12) as $scholar) {
            $this->command?->line('Scholar: '.($scholar->user_code ?? $scholar->id).' — '.$scholar->name);
        }
    }

    private function assertPrerequisites(): void
    {
        $required = ['admin', 'student', 'employee', 'department_head', 'pastor', 'cell_group_leader'];

        $available = Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $required)
            ->pluck('name');

        if ($available->count() !== count($required)) {
            throw new RuntimeException('Run RolesAndPermissionsSeeder before DummyDataSeeder.');
        }
    }

    private function seedTerm(): void
    {
        $this->term = AcademicTerm::active() ?? $this->createActiveTerm();

        $this->termStart = $this->term->starts_on !== null
            ? CarbonImmutable::parse($this->term->starts_on)->startOfDay()
            : CarbonImmutable::now('Asia/Manila')->startOfDay()->subDays(60);

        $this->termEnd = $this->term->ends_on !== null
            ? CarbonImmutable::parse($this->term->ends_on)->startOfDay()
            : CarbonImmutable::now('Asia/Manila')->startOfDay()->addDays(30);
    }

    private function createActiveTerm(): AcademicTerm
    {
        $now = CarbonImmutable::now('Asia/Manila');

        $start = $now->month >= 8 ? $now->year : $now->year - 1;
        $semester = $now->month >= 8 ? '1st Semester' : ($now->month <= 5 ? '2nd Semester' : 'Summer');

        return AcademicTerm::query()->updateOrCreate(
            [
                'academic_year_start' => $start,
                'academic_year_end' => $start + 1,
                'semester' => $semester,
            ],
            [
                'starts_on' => $now->startOfMonth()->toDateString(),
                'ends_on' => $now->addMonths(5)->endOfMonth()->toDateString(),
                'is_active' => true,
            ],
        );
    }

    /**
     * Take the sample scholars straight from the scholar module roster.
     */
    private function resolveRoster(): void
    {
        $this->roster = User::query()
            ->role('student')
            ->where('status', 'active')
            ->whereNotNull('first_name')
            ->whereNotNull('last_name')
            ->whereNotNull('user_code')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(self::ROSTER_SIZE)
            ->get()
            ->all();

        if ($this->roster === []) {
            throw new RuntimeException('No scholars found. Import or seed the scholar roster before DummyDataSeeder.');
        }
    }

    /**
     * Remove accounts invented by earlier runs of this seeder. Real scholars
     * and real staff are never touched.
     */
    private function purgeInventedAccounts(): void
    {
        $invented = User::query()
            ->where('email', 'like', 'dummy.%@'.self::DOMAIN)
            ->pluck('email');

        if ($invented->isEmpty()) {
            return;
        }

        $inventedIds = User::query()
            ->whereIn('email', $invented->all())
            ->pluck('id');

        DevotionVerification::query()->whereIn('verified_by', $inventedIds)->delete();

        $inventedRequestIds = RenewalRequest::query()
            ->whereIn('user_id', $inventedIds)
            ->pluck('id');

        ScholarshipVoucher::query()->whereIn('renewal_request_id', $inventedRequestIds)->delete();

        User::query()
            ->whereIn('id', $inventedIds)
            ->get()
            ->each(function (User $user): void {
                $user->teams()->detach();
                $user->syncRoles([]);
                $user->delete();
            });

        Team::query()->where('slug', 'dummy-scholarship-operations')->delete();
    }

    private function seedDepartments(): void
    {
        $this->call(DepartmentSeeder::class);

        $this->scholarshipOffice = Department::query()->updateOrCreate(
            ['code' => 'SCHOLAR'],
            ['name' => 'Scholar', 'description' => 'Scholarship and grants office'],
        );

        foreach ([
            ['code' => 'CLINIC', 'name' => 'Clinic', 'description' => 'Campus health services'],
            ['code' => 'GUIDANCE', 'name' => 'Guidance', 'description' => 'Student welfare and counselling'],
            ['code' => 'IT', 'name' => 'IT', 'description' => 'Infrastructure and helpdesk'],
            ['code' => 'REGISTRAR', 'name' => 'Registrar', 'description' => 'Records and enrolment'],
            ['code' => 'CASHIER', 'name' => 'Cashier', 'description' => 'Assessment and payments'],
            ['code' => 'OSA', 'name' => 'Osa', 'description' => 'Student affairs'],
        ] as $department) {
            Department::query()->updateOrCreate(
                ['code' => $department['code']],
                ['name' => $department['name'], 'description' => $department['description']],
            );
        }
    }

    /**
     * Every named staff member is a real account that already holds the role.
     * If a role has no account yet, one is created using a name taken from the
     * scholar roster — never an invented name.
     */
    private function resolveStaff(): void
    {
        $this->head = $this->roleUser('admin', 'scholar_head');
        $this->assistant = $this->roleUser('admin', 'assistant', [$this->head->id]);
        $this->departmentHead = $this->roleUser('department_head');
        $this->employee = $this->roleUser('employee');
        $this->pastor = $this->roleUser('pastor');
        $this->cellLeader = $this->roleUser('cell_group_leader');
        $this->scanner = $this->roleUser('employee', null, [$this->employee->id]);

        Department::query()->where('code', 'SCHOLAR')->update(['head_user_id' => $this->head->id]);
        Department::query()->where('code', 'IT')->update(['head_user_id' => $this->departmentHead->id]);
    }

    /**
     * @param  array<int, int>  $exclude
     */
    private function roleUser(string $role, ?string $position = null, array $exclude = []): User
    {
        $base = User::query()
            ->role($role)
            ->where('status', 'active')
            ->whereNotIn('id', $exclude);

        if ($position !== null) {
            $match = (clone $base)
                ->where('scholarship_position', $position)
                ->orderBy('id')
                ->first();

            if ($match !== null) {
                return $match;
            }
        }

        $existing = (clone $base)->orderBy('id')->first();

        if ($existing !== null) {
            return $existing;
        }

        return $this->createRoleAccountFromRoster($role);
    }

    private function createRoleAccountFromRoster(string $role): User
    {
        $scholar = $this->roster[0];

        $user = User::query()->firstOrNew(['email' => "dummy.staff.{$role}@".self::DOMAIN]);

        $user->fill([
            'first_name' => $scholar->first_name,
            'middle_name' => null,
            'last_name' => $scholar->last_name,
            'user_code' => 'DUM-STAFF-'.strtoupper($role),
            'status' => 'active',
            'department_id' => $this->scholarshipOffice->id,
            'added_academic_term_id' => $this->term->id,
        ]);

        $user->password = Hash::make(self::PASSWORD);

        $user->forceFill([
            'email_verified_at' => now(),
            'onboarding_completed_at' => now(),
            'password_decision_required' => false,
            'password_decision_made_at' => now(),
        ])->save();

        $user->syncRoles([$role]);

        return $user->fresh();
    }

    private function seedTeams(): void
    {
        $team = Team::query()->updateOrCreate(
            ['slug' => 'scholarship-operations'],
            ['name' => 'Scholarship Operations', 'is_personal' => false],
        );

        $members = [
            [$this->head, TeamRole::Owner],
            [$this->assistant, TeamRole::Admin],
            [$this->scanner, TeamRole::Member],
            [$this->employee, TeamRole::Member],
            [$this->departmentHead, TeamRole::Member],
        ];

        foreach ($this->roster as $index => $scholar) {
            $members[] = [$scholar, $index < 3 ? TeamRole::Admin : TeamRole::Member];
        }

        foreach ($members as [$user, $role]) {
            $user->teams()->syncWithoutDetaching([$team->id => ['role' => $role->value]]);
        }
    }

    private function seedDepartmentAssignments(): void
    {
        $assignments = [
            [$this->employee, 'GUIDANCE'],
            [$this->scanner, 'SCHOLAR'],
            [$this->departmentHead, 'IT'],
            [$this->pastor, 'SCHOLAR'],
            [$this->cellLeader, 'SCHOLAR'],
        ];

        foreach ($assignments as [$user, $code]) {
            DepartmentEmployeeAssignment::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'department_id' => Department::query()->where('code', $code)->value('id'),
                ],
                [
                    'starts_on' => $this->termStart->toDateString(),
                    'ends_on' => null,
                    'is_active' => true,
                    'assigned_by' => $this->head->id,
                ],
            );
        }

        ScholarshipScannerAssignment::query()->updateOrCreate(
            ['user_id' => $this->scanner->id, 'area' => 'SA'],
            ['permission_granted_by_assignment' => true, 'assigned_by' => $this->head->id],
        );

        ScholarshipScannerAssignment::query()->updateOrCreate(
            ['user_id' => $this->scanner->id, 'area' => 'Housekeeping'],
            ['permission_granted_by_assignment' => true, 'assigned_by' => $this->head->id],
        );

        if (! $this->scanner->hasPermissionTo('attendance.terminal.use')) {
            $this->scanner->givePermissionTo('attendance.terminal.use');
        }
    }

    private function seedQrTokens(): void
    {
        foreach ($this->roster as $scholar) {
            QrToken::query()->updateOrCreate(
                ['user_id' => $scholar->id, 'is_active' => true],
                [
                    'public_id' => (string) Str::uuid(),
                    'token_hash' => hash('sha256', 'sample-'.$scholar->id),
                    'issued_at' => $this->termStart,
                    'expires_at' => $this->termEnd->addMonth(),
                    'last_used_at' => null,
                    'revoked_at' => null,
                ],
            );
        }
    }

    private function seedAttendanceLogs(): void
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $lastChecked = $today->lessThan($this->termEnd) ? $today : $this->termEnd;
        $workdays = [];

        for ($cursor = $this->termStart; $cursor->lessThanOrEqualTo($lastChecked); $cursor = $cursor->addDay()) {
            if ($cursor->isWeekend()) {
                continue;
            }

            $workdays[] = $cursor;
        }

        foreach (array_slice($workdays, -20) as $index => $day) {
            foreach ($this->roster as $scholarIndex => $scholar) {
                $tokenId = QrToken::query()
                    ->where('user_id', $scholar->id)
                    ->where('is_active', true)
                    ->value('id');

                $roll = ($index + $scholarIndex) % 10;
                $status = match (true) {
                    $roll === 0 => AttendanceLog::STATUS_ABSENT,
                    $roll <= 2 => AttendanceLog::STATUS_LATE,
                    default => AttendanceLog::STATUS_ON_TIME,
                };

                $timeIn = $day->setTime(7, 45 + (($scholarIndex * 3) % 30));
                $timeOut = $status === AttendanceLog::STATUS_ABSENT ? null : $day->setTime(17, ($scholarIndex * 5) % 60);

                AttendanceLog::query()->updateOrCreate(
                    [
                        'user_id' => $scholar->id,
                        'academic_term_id' => $this->term->id,
                        'log_date' => $day->toDateString(),
                    ],
                    [
                        'time_in' => $status === AttendanceLog::STATUS_ABSENT ? null : $timeIn,
                        'time_out' => $timeOut,
                        'status' => $status,
                        'recorded_by' => $this->scanner->id,
                        'method' => AttendanceLog::METHOD_QR_SCAN,
                        'scanner_user_id' => $this->scanner->id,
                        'source_ip' => '192.168.10.'.(20 + $scholarIndex),
                        'source_device' => 'Scholarship Kiosk '.(1 + ($scholarIndex % 3)),
                        'scanned_at' => $timeOut ?? $timeIn,
                        'qr_token_id' => $tokenId,
                        'notes' => $status === AttendanceLog::STATUS_ABSENT
                            ? 'No scan recorded for the day'
                            : 'Sample attendance record',
                    ],
                );
            }
        }
    }

    private function seedFellowshipStructure(): void
    {
        $schedules = [];

        for ($index = 1; $index <= 5; $index++) {
            $schedules[] = $schedule = FellowshipSchedule::query()->updateOrCreate(
                ['academic_term_id' => $this->term->id, 'title' => "Scholarship Fellowship {$index}"],
                [
                    'scheduled_date' => $this->termStart->addWeeks($index)->toDateString(),
                    'start_time' => '18:00:00',
                    'end_time' => '20:00:00',
                    'location' => 'GRC Multi-purpose Hall',
                ],
            );

            $schedule->pastors()->syncWithoutDetaching([$this->pastor->id]);
        }

        foreach (array_slice($schedules, 0, 3) as $schedule) {
            foreach (['Alpha', 'Beta', 'Gamma'] as $lane) {
                $caregroup = Caregroup::query()->updateOrCreate(
                    ['fellowship_schedule_id' => $schedule->id, 'name' => "Caregroup {$lane}"],
                    [],
                );

                $caregroup->leaders()->syncWithoutDetaching([
                    $this->cellLeader->id,
                    $this->pastor->id,
                ]);

                $caregroup->students()->syncWithoutDetaching(
                    collect($this->roster)->pluck('id')->all(),
                );
            }
        }

        foreach (array_slice($schedules, 0, 4) as $scheduleIndex => $schedule) {
            foreach ($this->roster as $scholarIndex => $scholar) {
                FellowshipAttendance::query()->updateOrCreate(
                    ['user_id' => $scholar->id, 'fellowship_schedule_id' => $schedule->id],
                    [
                        'attended' => ($scholarIndex + $scheduleIndex) % 7 !== 0,
                        'verified_by' => $this->head->id,
                        'verified_at' => CarbonImmutable::parse($schedule->scheduled_date)->addHours(3),
                    ],
                );
            }
        }

        for ($meeting = 1; $meeting <= 8; $meeting++) {
            $meetingDate = $this->termStart->addWeeks($meeting - 1)->addDay()->toDateString();

            foreach ($this->roster as $scholarIndex => $scholar) {
                CaregroupAttendance::query()->updateOrCreate(
                    ['user_id' => $scholar->id, 'meeting_date' => $meetingDate],
                    [
                        'academic_term_id' => $this->term->id,
                        'attended' => $meeting <= 6 || $scholarIndex % 4 !== 0,
                        'verified_by' => $this->cellLeader->id,
                        'verified_at' => CarbonImmutable::parse($meetingDate)->addHours(2),
                    ],
                );
            }
        }
    }

    private function seedComplianceEvidence(): void
    {
        $batchOne = StudentDutyBatch::query()->updateOrCreate(
            ['academic_term_id' => $this->term->id, 'batch_number' => 1],
            [
                'starts_on' => $this->termStart->toDateString(),
                'ends_on' => $this->termStart->addWeeks(8)->toDateString(),
                'created_by' => $this->head->id,
            ],
        );

        $batchTwo = StudentDutyBatch::query()->updateOrCreate(
            ['academic_term_id' => $this->term->id, 'batch_number' => 2],
            [
                'starts_on' => $this->termStart->addWeeks(9)->toDateString(),
                'ends_on' => $this->termEnd->toDateString(),
                'created_by' => $this->head->id,
            ],
        );

        foreach ($this->roster as $index => $scholar) {
            $batch = $index % 2 === 0 ? $batchOne : $batchTwo;
            $dutyType = $scholar->duty_type === 'regular_duty' ? 'regular_duty' : 'gratis_duty';

            $assignment = StudentDutyAssignment::query()->updateOrCreate(
                ['student_id' => $scholar->id, 'academic_term_id' => $this->term->id],
                [
                    'duty_type' => $dutyType,
                    'student_duty_batch_id' => $batch->id,
                    'paper_reference' => 'DUTY-REF-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'starts_on' => $batch->starts_on,
                    'ends_on' => $batch->ends_on,
                    'notes' => 'Sample duty assignment',
                    'assigned_by' => $this->head->id,
                ],
            );

            foreach ([1, 2, 3] as $chunk) {
                GratisHour::query()->updateOrCreate(
                    [
                        'user_id' => $scholar->id,
                        'academic_term_id' => $this->term->id,
                        'description' => "Sample gratis duty {$chunk}",
                    ],
                    [
                        'student_duty_assignment_id' => $assignment->id,
                        'hours' => 20,
                        'duty_type' => $dutyType,
                        'verified_by' => $this->head->id,
                        'verified_at' => $this->termStart->addWeeks($chunk * 2)->addHours(5),
                    ],
                );
            }

            foreach (range(1, 4) as $month) {
                DevotionNotebook::query()->updateOrCreate(
                    [
                        'user_id' => $scholar->id,
                        'academic_term_id' => $this->term->id,
                        'month_number' => $month,
                    ],
                    [
                        'submission_date' => $this->termStart->addMonths($month - 1)->addDays(10)->toDateString(),
                        'file_path' => null,
                        'status' => $month === 4 && $index % 5 === 0 ? 'pending' : 'approved',
                        'rejection_reason' => null,
                        'verified_by' => $this->head->id,
                        'verified_at' => $this->termStart->addMonths($month - 1)->addDays(12),
                    ],
                );

                DevotionVerification::query()->updateOrCreate(
                    [
                        'user_id' => $scholar->id,
                        'academic_term_id' => $this->term->id,
                        'month_number' => $month,
                    ],
                    [
                        'status' => 'verified',
                        'verified_by' => $this->cellLeader->id,
                        'verified_at' => $this->termStart->addMonths($month - 1)->addDays(12),
                        'source' => 'cell_leader',
                        'source_file' => null,
                        'note' => 'Cell leader confirmation',
                    ],
                );
            }

            GradeSlipSubmission::query()->updateOrCreate(
                ['user_id' => $scholar->id, 'academic_term_id' => $this->term->id],
                [
                    'submission_date' => $this->termStart->addMonths(4)->toDateString(),
                    'file_path' => null,
                    'status' => $index % 6 === 0 ? 'pending' : 'verified',
                    'verified_by' => $index % 6 === 0 ? null : $this->head->id,
                    'verified_at' => $index % 6 === 0 ? null : $this->termStart->addMonths(4)->addDays(2),
                    'gwa' => 1.25 + (($index % 8) * 0.15),
                    'notes' => 'Sample grade slip record',
                ],
            );
        }
    }

    private function seedDutySchedules(): void
    {
        foreach ($this->roster as $index => $scholar) {
            $startsAt = $this->termStart->addDays(7 + $index)->setTime(8, 0);

            EmployeeDutySchedule::query()->updateOrCreate(
                [
                    'employee_id' => $this->scanner->id,
                    'student_id' => $scholar->id,
                    'academic_term_id' => $this->term->id,
                    'starts_at' => $startsAt,
                ],
                [
                    'department_id' => $this->scholarshipOffice->id,
                    'ends_at' => $startsAt->addHours(4),
                    'status' => 'scheduled',
                    'notes' => 'Sample kiosk duty schedule',
                    'created_by' => $this->head->id,
                ],
            );
        }
    }

    private function seedScholarshipCycles(): void
    {
        $this->updatingRules = ScholarshipRuleSet::createPublished(
            $this->term->id,
            ScholarshipApplicationPurpose::UpdatingMidterm->value,
            [
                'gratis_required_hours' => 60,
                'fellowship_required_count' => 4,
                'caregroup_required_count' => 8,
                'devotion_required_months' => 4,
                'maximum_gwa' => 2.50,
                'configuration' => ['approval_policy' => 'sample_seed'],
            ],
            $this->head->id,
        );

        $this->renewalRules = ScholarshipRuleSet::createPublished(
            $this->term->id,
            ScholarshipApplicationPurpose::Renewal->value,
            [
                'gratis_required_hours' => 60,
                'fellowship_required_count' => 4,
                'caregroup_required_count' => 8,
                'devotion_required_months' => 4,
                'maximum_gwa' => 2.50,
                'configuration' => ['approval_policy' => 'sample_seed'],
            ],
            $this->head->id,
        );

        $opensAt = $this->termStart->setTime(8, 0);
        $closesAt = $this->termEnd->setTime(17, 0);

        $this->renewalWindow = RenewalWindow::query()->updateOrCreate(
            [
                'academic_term_id' => $this->term->id,
                'opens_at' => $opensAt,
                'closes_at' => $closesAt,
            ],
            ['is_active' => true],
        );

        $this->updatingCycle = ScholarshipCycle::query()->updateOrCreate(
            [
                'academic_term_id' => $this->term->id,
                'purpose' => ScholarshipApplicationPurpose::UpdatingMidterm->value,
                'created_by' => $this->head->id,
            ],
            [
                'renewal_window_id' => null,
                'opens_at' => $opensAt,
                'closes_at' => $this->termStart->addWeeks(4)->setTime(17, 0),
                'is_active' => true,
            ],
        );

        $this->renewalCycle = ScholarshipCycle::query()->updateOrCreate(
            [
                'academic_term_id' => $this->term->id,
                'purpose' => ScholarshipApplicationPurpose::Renewal->value,
                'created_by' => $this->head->id,
            ],
            [
                'renewal_window_id' => $this->renewalWindow->id,
                'opens_at' => $opensAt,
                'closes_at' => $closesAt,
                'is_active' => true,
            ],
        );
    }

    private function seedUpdatingApplications(): void
    {
        $service = app(StudentComplianceService::class);

        foreach ($this->roster as $index => $scholar) {
            UpdatingApplication::query()->updateOrCreate(
                ['user_id' => $scholar->id, 'scholarship_cycle_id' => $this->updatingCycle->id],
                [
                    'academic_term_id' => $this->term->id,
                    'scholarship_rule_set_id' => $this->updatingRules->id,
                    'status' => match ($index % 4) {
                        0 => 'approved',
                        1 => 'pending_review',
                        2 => 'rejected',
                        default => 'pending_review',
                    },
                    'rule_snapshot' => $this->updatingRules->snapshot(),
                    'evaluation_snapshot' => $service->evaluationSnapshot(
                        $scholar,
                        $this->term->id,
                        ScholarshipApplicationPurpose::UpdatingMidterm->value,
                        $this->updatingRules,
                    ),
                    'submitted_at' => $this->termStart->addWeeks(2),
                    'reviewed_by' => $index % 4 === 1 ? null : $this->head->id,
                    'reviewed_at' => $index % 4 === 1 ? null : $this->termStart->addWeeks(3),
                    'review_notes' => $index % 4 === 2 ? 'Sample rejection: incomplete compliance evidence.' : null,
                ],
            );
        }
    }

    private function seedRenewalRequests(): void
    {
        $service = app(StudentComplianceService::class);

        foreach ($this->roster as $index => $scholar) {
            $status = match ($index % 5) {
                0, 1 => 'approved',
                2, 3 => 'pending_review',
                default => 'submitted',
            };

            $request = RenewalRequest::query()->updateOrCreate(
                ['user_id' => $scholar->id, 'academic_term_id' => $this->term->id],
                [
                    'renewal_window_id' => $this->renewalWindow->id,
                    'scholarship_cycle_id' => $this->renewalCycle->id,
                    'scholarship_rule_set_id' => $this->renewalRules->id,
                    'status' => $status,
                    'rule_snapshot' => $this->renewalRules->snapshot(),
                    'compliance_snapshot' => $service->evaluationSnapshot(
                        $scholar,
                        $this->term->id,
                        ScholarshipApplicationPurpose::Renewal->value,
                        $this->renewalRules,
                    ),
                    'submitted_at' => $this->termStart->addMonths(4),
                    'selected_renewal_date' => $this->termEnd->subDays(14)->toDateString(),
                    'voucher' => $status === 'approved' ? 'GRC-VOUCHER-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT) : null,
                    'control_number' => $status === 'approved' ? 'CTRL-'.str_pad((string) ($index + 100), 6, '0', STR_PAD_LEFT) : null,
                    'reviewed_by' => $status === 'approved' ? $this->head->id : null,
                    'reviewed_at' => $status === 'approved' ? $this->termStart->addMonths(4)->addDays(3) : null,
                    'notes' => 'Sample renewal request',
                ],
            );

            foreach ([
                ['old_cor', $index % 4 === 3 ? 'pending' : 'verified'],
                ['gradeslip', $index % 7 === 0 ? 'rejected' : 'verified'],
                ['id_photo', 'verified'],
            ] as [$type, $documentStatus]) {
                $content = "%PDF-1.4\n% sample {$type} for request {$request->id}\n%%EOF\n";

                RenewalDocument::query()->updateOrCreate(
                    ['renewal_request_id' => $request->id, 'type' => $type],
                    [
                        'original_name' => "sample-{$type}.pdf",
                        'mime_type' => 'application/pdf',
                        'size_bytes' => strlen($content),
                        'checksum' => hash('sha256', $content),
                        'provider' => 'filesystem',
                        'provider_key' => "sample/{$request->id}/{$type}.pdf",
                        'provider_metadata' => ['source' => 'sample_seed'],
                        'status' => $documentStatus,
                        'submitted_by' => $scholar->id,
                        'reviewed_by' => $documentStatus === 'pending' ? null : $this->head->id,
                        'reviewed_at' => $documentStatus === 'pending' ? null : $this->termStart->addMonths(4)->addDays(2),
                        'review_notes' => $documentStatus === 'rejected' ? 'Sample rejection: scan is unreadable.' : null,
                    ],
                );
            }

            if ($status === 'approved') {
                $code = 'GRC-'.strtoupper(Str::random(10));
                $voucherStatus = $index === 0 ? 'redeemed' : 'issued';
                $issuedAt = $this->termStart->addMonths(4)->addDays(3);
                $redeemedAt = $index === 0 ? $this->termStart->addMonths(4)->addDays(5) : null;

                $voucher = ScholarshipVoucher::query()->updateOrCreate(
                    ['renewal_request_id' => $request->id],
                    [
                        'code_hash' => hash('sha256', $code),
                        'code_ciphertext' => $code,
                        'status' => $voucherStatus,
                        'issued_at' => $issuedAt,
                        'expires_at' => $this->termEnd,
                        'redeemed_at' => $redeemedAt,
                        'redeemed_by' => $index === 0 ? $this->assistant->id : null,
                        'void_reason' => null,
                    ],
                );

                ScholarshipVoucherIssue::query()->updateOrCreate(
                    [
                        'renewal_request_id' => $request->id,
                        'issue_number' => 1,
                    ],
                    [
                        'legacy_voucher_id' => $voucher->id,
                        'code_ciphertext' => $code,
                        'code_hash' => hash('sha256', $code),
                        'code_reference' => substr((string) preg_replace('/[^A-Z0-9]/', '', $code), -8),
                        'status' => $voucherStatus,
                        'issued_at' => $issuedAt,
                        'expires_at' => $this->termEnd,
                        'redeemed_at' => $redeemedAt,
                        'redeemed_by' => $index === 0 ? $this->assistant->id : null,
                        'void_reason' => null,
                    ],
                );
            }

            if ($index === 2) {
                $updatingApplication = UpdatingApplication::query()
                    ->where('user_id', $scholar->id)
                    ->where('scholarship_cycle_id', $this->updatingCycle->id)
                    ->first();

                ScholarshipOverrideDecision::query()->updateOrCreate(
                    [
                        'user_id' => $scholar->id,
                        'academic_term_id' => $this->term->id,
                        'decision_type' => 'requirement_waiver',
                        'requirement_key' => 'gratis_hours',
                    ],
                    [
                        'renewal_request_id' => $request->id,
                        'updating_application_id' => $updatingApplication?->id,
                        'reason' => 'Sample override: clinic duty hours not captured by the kiosk.',
                        'previous_state' => ['is_complete' => false, 'hours' => 40],
                        'new_state' => ['is_complete' => true, 'hours' => 40, 'waived' => true],
                        'approved_by' => $this->head->id,
                    ],
                );
            }
        }
    }

    private function seedScholarshipSessions(): void
    {
        $sessions = [
            [
                'context' => 'fellowship',
                'title' => 'Scholarship Fellowship Attendance',
                'meeting_date' => $this->termStart->addWeeks(2)->toDateString(),
                'opens_at' => $this->termStart->addWeeks(2)->setTime(17, 30),
                'closes_at' => $this->termStart->addWeeks(2)->setTime(20, 30),
            ],
            [
                'context' => 'caregroup',
                'title' => 'Scholarship Caregroup Attendance',
                'meeting_date' => $this->termStart->addWeeks(3)->toDateString(),
                'opens_at' => $this->termStart->addWeeks(3)->setTime(17, 30),
                'closes_at' => $this->termStart->addWeeks(3)->setTime(20, 30),
            ],
        ];

        foreach ($sessions as $index => $sessionData) {
            $scheduleId = FellowshipSchedule::query()
                ->where('academic_term_id', $this->term->id)
                ->orderBy('scheduled_date')
                ->skip($index)
                ->value('id');

            $session = ScholarshipAttendanceSession::query()->updateOrCreate(
                [
                    'academic_term_id' => $this->term->id,
                    'context' => $sessionData['context'],
                    'title' => $sessionData['title'],
                ],
                [
                    'fellowship_schedule_id' => $scheduleId,
                    'meeting_date' => $sessionData['meeting_date'],
                    'opens_at' => $sessionData['opens_at'],
                    'closes_at' => $sessionData['closes_at'],
                    'status' => $index === 0 ? 'closed' : 'open',
                    'created_by' => $this->head->id,
                ],
            );

            ScholarshipSessionScanner::query()->updateOrCreate(
                [
                    'scholarship_attendance_session_id' => $session->id,
                    'user_id' => $this->scanner->id,
                ],
                ['assigned_by' => $this->head->id],
            );

            foreach ($this->roster as $scholarIndex => $scholar) {
                if ($scholarIndex % 6 === 5) {
                    continue;
                }

                ScholarshipSessionAttendance::query()->updateOrCreate(
                    [
                        'scholarship_attendance_session_id' => $session->id,
                        'user_id' => $scholar->id,
                    ],
                    [
                        'scanned_by' => $this->scanner->id,
                        'scanned_at' => CarbonImmutable::parse($sessionData['opens_at'])->addMinutes(10 + $scholarIndex),
                    ],
                );
            }
        }
    }

    private function seedImportBatch(): void
    {
        $session = ImportSession::query()->updateOrCreate(
            ['session_uuid' => 'd0000000-0000-4000-8000-000000000001'],
            [
                'user_id' => $this->head->id,
                'role_name' => 'student',
                'original_filename' => 'scholar-roster-sample.xlsx',
                'file_hash' => hash('sha256', 'scholar-roster-sample'),
                'total_rows' => 3,
                'total_chunks' => 2,
                'status' => 'completed',
                'processed_chunks' => 2,
                'created_count' => 2,
                'updated_count' => 0,
                'skipped_count' => 0,
                'failed_count' => 1,
                'aggregate_errors' => ['validation' => 1],
                'started_at' => $this->termStart->setTime(9, 0),
                'completed_at' => $this->termStart->setTime(9, 5),
            ],
        );

        $chunks = [
            [0, 'completed', 2, 0, 1],
            [1, 'completed', 0, 0, 1],
            [2, 'pending', 0, 0, 0],
        ];

        foreach ($chunks as [$index, $status, $rows, $failed, $skipped]) {
            ImportChunk::query()->updateOrCreate(
                ['import_session_id' => $session->id, 'chunk_index' => $index],
                [
                    'rows_json' => json_encode([
                        ['user_code' => $this->roster[$index]->user_code ?? null],
                    ]),
                    'total_rows' => $rows,
                    'status' => $status,
                    'created_count' => $rows,
                    'updated_count' => 0,
                    'skipped_count' => $skipped,
                    'failed_count' => $failed,
                    'errors' => $failed > 0 ? [['row' => 1, 'message' => 'Duplicate user code']] : null,
                    'attempts' => $status === 'pending' ? 0 : 1,
                    'processing_started_at' => $status === 'pending' ? null : $this->termStart->setTime(9, 0),
                    'completed_at' => $status === 'completed' ? $this->termStart->setTime(9, 4) : null,
                ],
            );
        }

        $errorChunk = ImportChunk::query()
            ->where('import_session_id', $session->id)
            ->where('chunk_index', 1)
            ->first();

        if ($errorChunk !== null) {
            ImportError::query()->updateOrCreate(
                [
                    'import_session_id' => $session->id,
                    'import_chunk_id' => $errorChunk->id,
                    'row_number' => 3,
                ],
                [
                    'row_data' => [
                        'user_code' => $this->roster[0]->user_code ?? null,
                        'name' => $this->roster[0]->name,
                    ],
                    'error_type' => 'validation',
                    'error_message' => 'User code already exists in the roster.',
                ],
            );
        }
    }

    private function seedSystemSettings(): void
    {
        $settings = [
            ['attendance.terminal.name', 'Scholarship Kiosk', 'string', 'attendance', 'Display name of the scanning terminal'],
            ['attendance.grace_minutes', '15', 'integer', 'attendance', 'Minutes after the start time before a scan is late'],
            ['attendance.source_ip_allowlist', '192.168.10.0/24', 'string', 'attendance', 'Kiosk network range'],
            ['scholarship.gwa_floor', '2.50', 'float', 'scholarship', 'Highest GWA that still passes review'],
            ['scholarship.renewal_notice_days', '14', 'integer', 'scholarship', 'Days before the window closes to notify scholars'],
            ['import.chunk_size', '500', 'integer', 'import', 'Rows per import chunk'],
            ['notifications.digest_hour', '18', 'integer', 'notifications', 'Hour the daily digest fires'],
        ];

        foreach ($settings as [$key, $value, $type, $group, $description]) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'type' => $type,
                    'group' => $group,
                    'description' => $description,
                    'updated_by' => $this->head->id,
                ],
            );
        }
    }

    private function seedAuditLogs(): void
    {
        $events = [
            ['attendance', 'scan', AttendanceLog::class, 'Kiosk scan accepted'],
            ['scholarship', 'review', RenewalRequest::class, 'Renewal request reviewed'],
            ['scholarship', 'publish_rules', ScholarshipRuleSet::class, 'Rule set published'],
            ['people', 'import', ImportSession::class, 'Roster import completed'],
            ['people', 'assign_scanner', ScholarshipScannerAssignment::class, 'Scanner area granted'],
            ['system', 'update_setting', SystemSetting::class, 'Setting changed'],
        ];

        foreach ($events as $index => [$module, $action, $targetType, $context]) {
            AuditLog::query()->updateOrCreate(
                [
                    'module' => $module,
                    'action' => $action,
                    'created_at' => $this->termStart->addDays($index)->setTime(10, $index),
                ],
                [
                    'user_id' => $this->head->id,
                    'target_type' => $targetType,
                    'target_id' => (string) ($index + 1),
                    'context' => ['note' => $context, 'seeded' => true],
                    'ip_address' => '192.168.10.'.(30 + $index),
                    'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) SampleSeeder/1.0',
                ],
            );
        }
    }

    private function seedEmailOtps(): void
    {
        foreach (array_slice($this->roster, 0, 3) as $index => $scholar) {
            EmailOtp::query()->updateOrCreate(
                [
                    'user_id' => $scholar->id,
                    'email' => $this->otpEmailFor($scholar),
                ],
                [
                    'otp' => '123456',
                    'expires_at' => $this->termStart->addDays($index)->addMinutes(10),
                    'used_at' => $index === 0 ? $this->termStart->addDays($index)->addMinutes(4) : null,
                    'attempts' => $index,
                ],
            );
        }
    }

    private function labelFor(User $user): string
    {
        return $user->name.' <'.($user->email ?: $user->user_code ?: '#'.$user->id).'>';
    }

    private function otpEmailFor(User $scholar): string
    {
        if (filled($scholar->email)) {
            return $scholar->email;
        }

        return Str::slug($scholar->user_code ?: 'scholar-'.$scholar->id).'@'.self::DOMAIN;
    }
}
