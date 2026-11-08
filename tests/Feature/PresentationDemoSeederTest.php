<?php

use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\FellowshipAttendance;
use App\Models\GratisHour;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipScannerAssignment;
use App\Models\User;
use App\Services\StudentComplianceService;
use Database\Seeders\PresentationDemoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('presentation demo seeder creates the three demo flows and is repeatable', function (): void {
    $unrelatedUser = User::factory()->create([
        'email' => 'unrelated@grc-attendance.local',
        'user_code' => 'UNRELATED-001',
    ]);

    $this->seed(PresentationDemoSeeder::class);

    $admin = User::query()->where('email', 'demo.admin@grc-attendance.local')->firstOrFail();
    $scanner = User::query()->where('email', 'demo.scanner.sa@grc-attendance.local')->firstOrFail();
    $student = User::query()->where('email', 'demo.student.primary@grc-attendance.local')->firstOrFail();
    $term = AcademicTerm::active();

    expect(User::query()->whereIn('email', [
        'demo.admin@grc-attendance.local',
        'demo.operations@grc-attendance.local',
        'demo.scholarship-head@grc-attendance.local',
        'demo.scanner.sa@grc-attendance.local',
        'demo.scanner.housekeeping@grc-attendance.local',
    ])->count())->toBe(5)
        ->and(User::query()->whereIn('user_code', [
            'DEMO-STU-001',
            'DEMO-STU-002',
            'DEMO-STU-003',
            'DEMO-STU-004',
            'DEMO-STU-005',
            'DEMO-STU-006',
        ])->count())->toBe(6)
        ->and($admin->hasRole('admin'))->toBeTrue()
        ->and($scanner->hasRole('employee'))->toBeTrue()
        ->and($scanner->hasDirectPermission('attendance.terminal.use'))->toBeTrue()
        ->and($student->hasRole('student'))->toBeTrue()
        ->and($student->academicTerms()->whereKey($term?->id)->exists())->toBeTrue()
        ->and(ScholarshipScannerAssignment::query()->where('user_id', $scanner->id)->where('area', 'SA')->exists())->toBeTrue()
        ->and(AttendanceLog::query()->where('recorded_by', $scanner->id)->exists())->toBeTrue()
        ->and((float) GratisHour::query()->where('user_id', $student->id)->whereNotNull('verified_at')->sum('hours'))->toBe(60.0)
        ->and(FellowshipAttendance::query()->where('user_id', $student->id)->where('attended', true)->count())->toBe(4)
        ->and(CaregroupAttendance::query()->where('user_id', $student->id)->where('attended', true)->count())->toBe(8)
        ->and(DevotionNotebook::query()->where('user_id', $student->id)->where('status', 'approved')->count())->toBe(4);

    $passwordHash = $admin->password;

    $this->seed(PresentationDemoSeeder::class);

    expect(User::query()->where('email', 'demo.admin@grc-attendance.local')->count())->toBe(1)
        ->and(User::query()->where('email', 'demo.admin@grc-attendance.local')->firstOrFail()->password)->toBe($passwordHash)
        ->and(ScholarshipScannerAssignment::query()->where('user_id', $scanner->id)->where('area', 'SA')->count())->toBe(1)
        ->and(User::query()->whereKey($unrelatedUser->id)->exists())->toBeTrue();
});

test('caregroup compliance keeps the attended count instead of casting the aggregate to boolean', function (): void {
    $this->seed(PresentationDemoSeeder::class);

    $student = User::query()->where('user_code', 'DEMO-STU-001')->firstOrFail();
    $term = AcademicTerm::query()->where('is_active', true)->firstOrFail();
    $status = app(StudentComplianceService::class)->deriveCaregroupStatus($student, $term->id);

    expect($status['attended'])->toBe(8)
        ->and($status['requirementMet'])->toBeTrue();
});

test('presentation demo seeder follows the configured devotion month count', function (): void {
    $rules = ScholarshipRuleSet::current();

    ScholarshipRuleSet::createVersion([
        'gratis_required_hours' => $rules->gratis_required_hours,
        'fellowship_required_count' => $rules->fellowship_required_count,
        'caregroup_required_count' => $rules->caregroup_required_count,
        'devotion_required_months' => 6,
        'maximum_gwa' => $rules->maximum_gwa,
    ]);

    $this->seed(PresentationDemoSeeder::class);

    $student = User::query()->where('user_code', 'DEMO-STU-001')->firstOrFail();

    expect(DevotionNotebook::query()
        ->where('user_id', $student->id)
        ->where('status', 'approved')
        ->count())->toBe(6);
});
