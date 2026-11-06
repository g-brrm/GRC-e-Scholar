<?php

use App\Livewire\AdminCaregroupAttendance;
use App\Livewire\AdminDevotionNotebooks;
use App\Livewire\FellowshipSchedules;
use App\Livewire\RenewalRequests;
use App\Livewire\ReviewQueues\AdvanceDutyQueue;
use App\Livewire\ReviewQueues\BeadleCreditQueue;
use App\Livewire\ReviewQueues\CaregroupAttendanceQueue;
use App\Livewire\ReviewQueues\DevotionNotebookQueue;
use App\Livewire\ReviewQueues\FellowshipAttendanceQueue;
use App\Livewire\ReviewQueues\GradeSlipQueue;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function roleModuleHealthUser(string $role): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    $user->assignRole($role);

    return $user->fresh();
}

test('admin can render permission-backed scholarship modules', function (): void {
    $admin = roleModuleHealthUser('admin');

    foreach ([
        'admin.renewal-windows',
        'admin.fellowship-schedules',
        'admin.gratis-hours',
        'admin.devotion-notebooks',
    ] as $routeName) {
        $this->actingAs($admin)
            ->get(route($routeName))
            ->assertOk();
    }
});

test('student and employee portal modules render through all published entry points', function (): void {
    $student = roleModuleHealthUser('student');

    foreach ([
        'student.dashboard',
        'student.attendance',
        'student.fellowships',
        'student.gratis-hours',
        'student.renewal',
        'student.caregroup',
        'student.devotion-notebook',
        'student.grade-slip',
        'portal.student.dashboard',
        'portal.student.attendance',
        'portal.student.caregroup',
        'portal.student.devotion-notebook',
        'portal.student.grade-slip',
    ] as $routeName) {
        $this->actingAs($student)
            ->get(route($routeName))
            ->assertOk();
    }

    $employee = roleModuleHealthUser('employee');

    foreach ([
        'employee.dashboard',
        'employee.attendance',
        'portal.employee.dashboard',
        'portal.employee.attendance',
    ] as $routeName) {
        $this->actingAs($employee)
            ->get(route($routeName))
            ->assertOk();
    }
});

test('review queues render and role dashboards land on an authorized queue', function (): void {
    $admin = roleModuleHealthUser('admin');

    foreach ([
        'admin.queues.fellowship-attendance',
        'admin.queues.caregroup-attendance',
        'admin.queues.devotion-notebooks',
        'admin.queues.grade-slips',
        'admin.queues.advance-duty',
        'admin.queues.beadle-credits',
        'admin.queues.renewal-approvals',
    ] as $routeName) {
        $this->actingAs($admin)
            ->get(route($routeName))
            ->assertOk();
    }

    $cellGroupLeader = roleModuleHealthUser('cell_group_leader');
    $this->actingAs($cellGroupLeader)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.queues.caregroup-attendance'));
    $this->actingAs($cellGroupLeader)
        ->get(route('admin.queues.caregroup-attendance'))
        ->assertOk();

    $pastor = roleModuleHealthUser('pastor');
    $this->actingAs($pastor)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.queues.renewal-approvals'));
    $this->actingAs($pastor)
        ->get(route('admin.queues.renewal-approvals'))
        ->assertOk();
});

test('document review queues load academic term labels from their source columns', function (): void {
    $admin = roleModuleHealthUser('admin');
    $student = roleModuleHealthUser('student');
    $termId = AcademicTerm::activeId();
    $term = AcademicTerm::query()->findOrFail($termId);
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $termId,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    $renewalRequest = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'renewal_window_id' => $window->id,
        'status' => 'submitted',
    ]);

    $gradeSlip = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'status' => 'pending',
    ]);

    foreach ([
        GradeSlipQueue::class => [$gradeSlip, GradeSlipSubmission::class],
        RenewalApprovalQueue::class => [$renewalRequest, RenewalRequest::class],
    ] as $component => [$record, $modelClass]) {
        $componentInstance = new $component;
        $queryWith = (new ReflectionClass($componentInstance))->getMethod('queryWith');
        $queryWith->setAccessible(true);
        $loadedRecord = $modelClass::query()
            ->whereKey($record->getKey())
            ->with($queryWith->invoke($componentInstance))
            ->firstOrFail();

        expect($loadedRecord->academicTerm?->label)->toBe($term->label);

        Livewire::actingAs($admin)
            ->test($component)
            ->assertSee($term->label);
    }
});

test('approve-only renewal reviewers can open the queue but cannot reject', function (): void {
    $approver = roleModuleHealthUser('employee');
    $approver->givePermissionTo('renewal.requests.approve');

    $this->actingAs($approver)
        ->get(route('admin.queues.renewal-approvals'))
        ->assertOk();

    Livewire::actingAs($approver)
        ->test(RenewalRequests::class)
        ->call('rejectRequest')
        ->assertForbidden();
});

test('review queue views use the shared close action', function (): void {
    $admin = roleModuleHealthUser('admin');

    foreach ([
        FellowshipAttendanceQueue::class,
        CaregroupAttendanceQueue::class,
        DevotionNotebookQueue::class,
        GradeSlipQueue::class,
        AdvanceDutyQueue::class,
        BeadleCreditQueue::class,
        RenewalApprovalQueue::class,
    ] as $component) {
        Livewire::actingAs($admin)
            ->test($component)
            ->call('closeReview')
            ->assertSet('showReviewModal', false);
    }
});

test('attendance review queues open records using their actual model relations', function (): void {
    $admin = roleModuleHealthUser('admin');
    $student = roleModuleHealthUser('student');
    $termId = AcademicTerm::activeId();

    $caregroupAttendance = CaregroupAttendance::create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'meeting_date' => now()->toDateString(),
        'attended' => true,
    ]);

    $schedule = FellowshipSchedule::create([
        'academic_term_id' => $termId,
        'title' => 'Test Fellowship',
        'scheduled_date' => now()->toDateString(),
        'location' => 'Test Hall',
    ]);

    $fellowshipAttendance = FellowshipAttendance::create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(CaregroupAttendanceQueue::class)
        ->call('openReview', $caregroupAttendance->id)
        ->assertSet('showReviewModal', true)
        ->call('reject');

    expect($caregroupAttendance->fresh()->verified_by)->toBe($admin->id);

    Livewire::actingAs($admin)
        ->test(FellowshipAttendanceQueue::class)
        ->call('openReview', $fellowshipAttendance->id)
        ->assertSet('showReviewModal', true)
        ->call('reject');

    expect($fellowshipAttendance->fresh()->verified_by)->toBe($admin->id);
});

test('fellowship schedule creation assigns the active academic term', function (): void {
    $admin = roleModuleHealthUser('admin');

    Livewire::actingAs($admin)
        ->test(FellowshipSchedules::class)
        ->set('title', 'Test Fellowship')
        ->set('scheduledDate', now()->addDay()->toDateString())
        ->set('startTime', '09:00')
        ->set('endTime', '10:00')
        ->set('location', 'Test Hall')
        ->call('save');

    expect(FellowshipSchedule::query()
        ->where('title', 'Test Fellowship')
        ->where('academic_term_id', AcademicTerm::activeId())
        ->exists())->toBeTrue();
});

test('cell group leaders cannot open another group attendance record', function (): void {
    $leader = roleModuleHealthUser('cell_group_leader');
    $managedStudent = roleModuleHealthUser('student');
    $managedStudent->update(['managed_by' => $leader->id]);
    $outsideStudent = roleModuleHealthUser('student');
    $termId = AcademicTerm::activeId();

    $managedRecord = CaregroupAttendance::create([
        'user_id' => $managedStudent->id,
        'academic_term_id' => $termId,
        'meeting_date' => now()->subDay()->toDateString(),
        'attended' => true,
    ]);

    $outsideRecord = CaregroupAttendance::create([
        'user_id' => $outsideStudent->id,
        'academic_term_id' => $termId,
        'meeting_date' => now()->toDateString(),
        'attended' => true,
    ]);

    Livewire::actingAs($leader)
        ->test(CaregroupAttendanceQueue::class)
        ->call('openReview', $managedRecord->id)
        ->assertSet('showReviewModal', true)
        ->call('closeReview');

    expect(fn () => Livewire::actingAs($leader)
        ->test(CaregroupAttendanceQueue::class)
        ->call('openReview', $outsideRecord->id))
        ->toThrow(ModelNotFoundException::class);
});

test('cell group leaders cannot access another student through direct admin actions', function (): void {
    $leader = roleModuleHealthUser('cell_group_leader');
    $managedStudent = roleModuleHealthUser('student');
    $managedStudent->update(['managed_by' => $leader->id]);
    $outsideStudent = roleModuleHealthUser('student');
    $termId = AcademicTerm::activeId();

    $outsideAttendance = CaregroupAttendance::create([
        'user_id' => $outsideStudent->id,
        'academic_term_id' => $termId,
        'meeting_date' => now()->toDateString(),
        'attended' => true,
    ]);

    $outsideNotebook = DevotionNotebook::create([
        'user_id' => $outsideStudent->id,
        'academic_term_id' => $termId,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'file_path' => 'devotion/test.pdf',
        'status' => 'pending',
    ]);

    expect(fn () => Livewire::actingAs($leader)
        ->test(AdminCaregroupAttendance::class)
        ->call('selectStudent', $outsideStudent->id))
        ->toThrow(ModelNotFoundException::class);

    expect(fn () => Livewire::actingAs($leader)
        ->test(AdminCaregroupAttendance::class)
        ->call('verifyAttendance', $outsideAttendance->id))
        ->toThrow(ModelNotFoundException::class);

    expect(fn () => Livewire::actingAs($leader)
        ->test(AdminDevotionNotebooks::class)
        ->call('openReviewModal', $outsideStudent->id))
        ->toThrow(ModelNotFoundException::class);

    expect(fn () => Livewire::actingAs($leader)
        ->test(AdminDevotionNotebooks::class)
        ->call('approveMonth', $outsideNotebook->id))
        ->toThrow(ModelNotFoundException::class);
});
