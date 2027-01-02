<?php

use App\Livewire\Departments;
use App\Livewire\PastorCellLeaders;
use App\Livewire\ReviewQueues\GradeSlipQueue;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Livewire\ScholarshipScholars;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\Department;
use App\Models\DevotionNotebook;
use App\Models\GradeSlipSubmission;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeVerifiedRoleUser(string $role, array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
        'password_decision_required' => false,
    ], $overrides));

    $user->syncRoles([$role]);

    return $user;
}

describe('QR Code Cross-User & Cross-Role Authorization', function () {
    it('allows a user to view and download their own QR code but blocks other students', function () {
        $studentA = makeVerifiedRoleUser('student');
        $studentB = makeVerifiedRoleUser('student');

        $this->actingAs($studentA)
            ->get(route('users.qr.show', $studentA))
            ->assertOk();

        $this->actingAs($studentA)
            ->get(route('users.qr.download', $studentA))
            ->assertOk();

        $this->actingAs($studentA)
            ->get(route('users.qr.show', $studentB))
            ->assertForbidden();

        $this->actingAs($studentA)
            ->get(route('users.qr.download', $studentB))
            ->assertForbidden();
    });

    it('blocks employee, pastor, and cell_group_leader from viewing or downloading a student QR code', function (string $role) {
        $actor = makeVerifiedRoleUser($role);
        $student = makeVerifiedRoleUser('student');

        $this->actingAs($actor)
            ->get(route('users.qr.show', $student))
            ->assertForbidden();

        $this->actingAs($actor)
            ->get(route('users.qr.download', $student))
            ->assertForbidden();
    })->with(['employee', 'pastor', 'cell_group_leader']);

    it('allows department_head to view same-department QR but blocks cross-department QR', function () {
        $deptA = Department::query()->create(['name' => 'Dept Alpha', 'code' => 'ALP']);
        $deptB = Department::query()->create(['name' => 'Dept Beta', 'code' => 'BET']);

        $deptHead = makeVerifiedRoleUser('department_head', ['department_id' => $deptA->id]);
        $sameDeptStudent = makeVerifiedRoleUser('student', ['department_id' => $deptA->id]);
        $otherDeptStudent = makeVerifiedRoleUser('student', ['department_id' => $deptB->id]);

        $this->actingAs($deptHead)
            ->get(route('users.qr.show', $sameDeptStudent))
            ->assertOk();

        $this->actingAs($deptHead)
            ->get(route('users.qr.show', $otherDeptStudent))
            ->assertForbidden();

        $this->actingAs($deptHead)
            ->get(route('users.qr.download', $otherDeptStudent))
            ->assertForbidden();
    });

    it('blocks an unassigned department_head (department_id null) from viewing another unassigned user QR code', function () {
        $unassignedDeptHead = makeVerifiedRoleUser('department_head', ['department_id' => null]);
        $unassignedStudent = makeVerifiedRoleUser('student', ['department_id' => null]);

        $this->actingAs($unassignedDeptHead)
            ->get(route('users.qr.show', $unassignedStudent))
            ->assertForbidden();

        $this->actingAs($unassignedDeptHead)
            ->get(route('users.qr.download', $unassignedStudent))
            ->assertForbidden();
    });
});

describe('Scholarship Document Cross-User & Cross-Role Authorization', function () {
    it('allows a student to view own grade slip and devotion notebook but blocks another student', function () {
        Storage::fake('local');
        Storage::disk('local')->put('private/grade-slip.pdf', '%PDF-1.4 test');
        Storage::disk('local')->put('private/devotion.pdf', '%PDF-1.4 test');

        $term = AcademicTerm::factory()->create(['is_active' => true]);
        $studentA = makeVerifiedRoleUser('student');
        $studentB = makeVerifiedRoleUser('student');

        $gradeSlip = GradeSlipSubmission::query()->create([
            'user_id' => $studentA->id,
            'academic_term_id' => $term->id,
            'submission_date' => now()->toDateString(),
            'file_path' => 'private/grade-slip.pdf',
            'original_name' => 'grade-slip.pdf',
            'gwa' => 1.50,
            'status' => 'pending',
        ]);

        $devotion = DevotionNotebook::query()->create([
            'user_id' => $studentA->id,
            'academic_term_id' => $term->id,
            'submission_date' => now()->toDateString(),
            'month_number' => 1,
            'file_path' => 'private/devotion.pdf',
            'original_name' => 'devotion.pdf',
            'status' => 'pending',
        ]);

        $this->actingAs($studentA)
            ->get(route('scholarship.documents.file', ['type' => 'grade-slip', 'document' => $gradeSlip->id]))
            ->assertOk();

        $this->actingAs($studentB)
            ->get(route('scholarship.documents.file', ['type' => 'grade-slip', 'document' => $gradeSlip->id]))
            ->assertForbidden();

        $this->actingAs($studentB)
            ->get(route('scholarship.documents.file', ['type' => 'devotion-notebook', 'document' => $devotion->id]))
            ->assertForbidden();
    });

    it('blocks employee, department_head, pastor, and cell_group_leader from viewing a student grade slip', function (string $role) {
        Storage::fake('local');
        Storage::disk('local')->put('private/grade-slip.pdf', '%PDF-1.4 test');

        $term = AcademicTerm::factory()->create(['is_active' => true]);
        $student = makeVerifiedRoleUser('student');
        $actor = makeVerifiedRoleUser($role);

        $gradeSlip = GradeSlipSubmission::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'submission_date' => now()->toDateString(),
            'file_path' => 'private/grade-slip.pdf',
            'original_name' => 'grade-slip.pdf',
            'gwa' => 1.75,
            'status' => 'pending',
        ]);

        $this->actingAs($actor)
            ->get(route('scholarship.documents.file', ['type' => 'grade-slip', 'document' => $gradeSlip->id]))
            ->assertForbidden();
    })->with(['employee', 'department_head', 'pastor', 'cell_group_leader']);
});

describe('Attendance Log Print Authorization & Department Scoping', function () {
    it('blocks student, employee, pastor, and cell_group_leader from attendance logs print', function (string $role) {
        $actor = makeVerifiedRoleUser($role);

        $this->actingAs($actor)
            ->get(route('attendance-logs.print'))
            ->assertForbidden();
    })->with(['student', 'employee', 'pastor', 'cell_group_leader']);

    it('scopes attendance logs print strictly to department_head own department even when tampering query params', function () {
        $term = AcademicTerm::factory()->create(['is_active' => true]);
        $deptA = Department::query()->create(['name' => 'Dept Alpha', 'code' => 'ALP']);
        $deptB = Department::query()->create(['name' => 'Dept Beta', 'code' => 'BET']);

        $deptHead = makeVerifiedRoleUser('department_head', ['department_id' => $deptA->id]);
        $studentA = makeVerifiedRoleUser('student', ['department_id' => $deptA->id, 'name' => 'Alice Alpha']);
        $studentB = makeVerifiedRoleUser('student', ['department_id' => $deptB->id, 'name' => 'Bob Beta']);

        $logA = AttendanceLog::query()->create([
            'user_id' => $studentA->id,
            'academic_term_id' => $term->id,
            'log_date' => now()->toDateString(),
            'time_in' => now()->subHours(2),
            'status' => 'on_time',
        ]);

        $logB = AttendanceLog::query()->create([
            'user_id' => $studentB->id,
            'academic_term_id' => $term->id,
            'log_date' => now()->toDateString(),
            'time_in' => now()->subHours(2),
            'status' => 'on_time',
        ]);

        $response = $this->actingAs($deptHead)
            ->get(route('attendance-logs.print', [
                'department' => $deptB->id,
                'selected' => $logB->id,
            ]));

        $response->assertOk();
        $response->assertDontSee('Bob Beta');
        expect($response->viewData('logs')->pluck('id')->all())->not->toContain($logB->id);

        $ownResponse = $this->actingAs($deptHead)
            ->get(route('attendance-logs.print'));

        $ownResponse->assertOk();
        expect($ownResponse->viewData('logs')->pluck('id')->all())->toContain($logA->id);
        expect($ownResponse->viewData('logs')->pluck('id')->all())->not->toContain($logB->id);
    });
});

describe('Cross-Role Route & Livewire Component Access Boundaries', function () {
    it('blocks student from admin, queue, and pastor routes', function (string $routeName) {
        $student = makeVerifiedRoleUser('student');

        $this->actingAs($student)
            ->get(route($routeName))
            ->assertForbidden();
    })->with([
        'scholarship.scholars',
        'admin.queues.grade-slips',
        'admin.queues.renewal-approvals',
        'admin.queues.updating-approvals',
        'departments',
        'pastor.cell-leaders',
        'roles-permissions',
    ]);

    it('blocks employee from scholarship admin and review queue routes', function (string $routeName) {
        $employee = makeVerifiedRoleUser('employee');

        $this->actingAs($employee)
            ->get(route($routeName))
            ->assertForbidden();
    })->with([
        'scholarship.scholars',
        'admin.queues.grade-slips',
        'admin.queues.renewal-approvals',
        'departments',
        'user-management',
    ]);

    it('blocks pastor and cell_group_leader from grade slip, renewal, and departments routes', function (string $role, string $routeName) {
        $actor = makeVerifiedRoleUser($role);

        $this->actingAs($actor)
            ->get(route($routeName))
            ->assertForbidden();
    })->with([
        ['pastor', 'admin.queues.grade-slips'],
        ['pastor', 'admin.queues.renewal-approvals'],
        ['pastor', 'departments'],
        ['cell_group_leader', 'admin.queues.grade-slips'],
        ['cell_group_leader', 'admin.queues.renewal-approvals'],
        ['cell_group_leader', 'pastor.cell-leaders'],
    ]);

    it('blocks unauthorized roles from directly invoking Livewire actions on restricted components', function () {
        $student = makeVerifiedRoleUser('student');
        $this->actingAs($student);

        Livewire::test(ScholarshipScholars::class)->assertForbidden();
        Livewire::test(GradeSlipQueue::class)->assertForbidden();
        Livewire::test(RenewalApprovalQueue::class)->assertForbidden();
        Livewire::test(Departments::class)->assertForbidden();
        Livewire::test(PastorCellLeaders::class)->assertForbidden();
    });
});
