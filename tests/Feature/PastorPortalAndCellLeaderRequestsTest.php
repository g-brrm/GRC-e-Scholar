<?php

use App\Livewire\PastorCellLeaders;
use App\Livewire\PastorDashboard;
use App\Livewire\PastorFellowship;
use App\Livewire\PastorSchedules;
use App\Livewire\ReviewQueues\CellLeaderRequestsQueue;
use App\Models\AcademicTerm;
use App\Models\Caregroup;
use App\Models\CellLeaderRequest;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createPortalUser(string $role, string $email, ?string $church = null, ?string $position = null): User
{
    $user = User::factory()->create([
        'email' => $email,
        'status' => 'active',
        'church' => $church,
        'scholarship_position' => $position,
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
        'password_decision_required' => false,
    ]);

    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('pastor dashboard renders scoped fellowship metrics and forbids non-pastors', function (): void {
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $pastor = createPortalUser('pastor', 'pastor.home@test.local', 'Hope Church');
    $otherPastor = createPortalUser('pastor', 'other.pastor@test.local', 'Other Church');
    $student = createPortalUser('student', 'student.home@test.local');

    $mySchedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Hope Youth Night',
        'scheduled_date' => now()->addDays(2)->toDateString(),
        'church' => 'Hope Church',
    ]);
    $mySchedule->pastors()->attach($pastor->id);

    $otherSchedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Other Gathering',
        'scheduled_date' => now()->addDays(2)->toDateString(),
        'church' => 'Other Church',
    ]);
    $otherSchedule->pastors()->attach($otherPastor->id);

    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $mySchedule->id,
        'attended' => true,
        'verified_at' => null,
    ]);

    $this->actingAs($pastor)
        ->get(route('pastor.dashboard'))
        ->assertOk()
        ->assertSee('Hope Youth Night')
        ->assertDontSee('Other Gathering')
        ->assertSee('data-mobile-pastor-dashboard', false);

    $this->actingAs($student)
        ->get(route('pastor.dashboard'))
        ->assertForbidden();

    Livewire::actingAs($pastor)
        ->test(PastorDashboard::class)
        ->assertSee('0 of 1 attendance verified')
        ->assertSee('1 pending');
});

test('pastor can submit, cancel, and resubmit cell leader requests with duplicate checks', function (): void {
    $pastor = createPortalUser('pastor', 'pastor.submit@test.local', 'Hope Church');
    $existing = createPortalUser('student', 'already.exists@test.local');

    // Duplicate against existing user is blocked.
    Livewire::actingAs($pastor)
        ->test(PastorCellLeaders::class)
        ->set('rows', [[
            'first_name' => 'Dup',
            'middle_name' => '',
            'last_name' => 'User',
            'email' => $existing->email,
            'contact_no' => '',
            'caregroup_name' => '',
        ]])
        ->call('submitList')
        ->assertHasErrors(['rows.0.email']);

    // Duplicate within the same submission is blocked.
    Livewire::actingAs($pastor)
        ->test(PastorCellLeaders::class)
        ->set('rows', [
            ['first_name' => 'Ana', 'middle_name' => '', 'last_name' => 'Cruz', 'email' => 'dup@church.test', 'contact_no' => '', 'caregroup_name' => ''],
            ['first_name' => 'Ben', 'middle_name' => '', 'last_name' => 'Cruz', 'email' => 'DUP@church.test', 'contact_no' => '', 'caregroup_name' => ''],
        ])
        ->call('submitList')
        ->assertHasErrors(['rows.1.email']);

    // Valid submission creates pending_review row scoped to pastor church.
    Livewire::actingAs($pastor)
        ->test(PastorCellLeaders::class)
        ->set('rows', [[
            'first_name' => 'Grace',
            'middle_name' => 'M.',
            'last_name' => 'Mendoza',
            'email' => 'Grace.Mendoza@church.test',
            'contact_no' => '09171234567',
            'caregroup_name' => 'Alpha Group',
        ]])
        ->call('submitList')
        ->assertHasNoErrors();

    $request = CellLeaderRequest::query()->firstOrFail();
    expect($request->email)->toBe('grace.mendoza@church.test')
        ->and($request->church)->toBe('Hope Church')
        ->and($request->status)->toBe(CellLeaderRequest::STATUS_PENDING_REVIEW);

    // Pastor can cancel own pending request.
    Livewire::actingAs($pastor)
        ->test(PastorCellLeaders::class)
        ->call('cancelRequest', $request->id);

    expect($request->fresh()->status)->toBe(CellLeaderRequest::STATUS_CANCELLED);
});

test('admin can approve and return cell leader requests and approval creates account once', function (): void {
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $pastor = createPortalUser('pastor', 'pastor.flow@test.local', 'Hope Church');
    $admin = createPortalUser('admin', 'admin.reviewer@test.local', null, 'scholar_head');
    $student = createPortalUser('student', 'student.blocked@test.local');

    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Alpha Fellowship',
        'scheduled_date' => now()->addDays(3)->toDateString(),
        'church' => 'Hope Church',
    ]);
    $schedule->pastors()->attach($pastor->id);
    $caregroup = Caregroup::query()->create([
        'fellowship_schedule_id' => $schedule->id,
        'name' => 'Alpha Group',
    ]);

    $approveReq = CellLeaderRequest::query()->create([
        'submitted_by' => $pastor->id,
        'church' => 'Hope Church',
        'first_name' => 'Daniel',
        'last_name' => 'Santos',
        'email' => 'daniel.santos@church.test',
        'caregroup_name' => 'Alpha Group',
        'status' => CellLeaderRequest::STATUS_PENDING_REVIEW,
    ]);

    $returnReq = CellLeaderRequest::query()->create([
        'submitted_by' => $pastor->id,
        'church' => 'Hope Church',
        'first_name' => 'Hannah',
        'last_name' => 'Lim',
        'email' => 'bad-email@chruch.test',
        'status' => CellLeaderRequest::STATUS_PENDING_REVIEW,
    ]);

    // Admin approves request -> creates active cell_group_leader + links caregroup + reveals temp password.
    Livewire::actingAs($admin)
        ->test(CellLeaderRequestsQueue::class)
        ->call('approve', $approveReq->id)
        ->assertHasNoErrors()
        ->assertSee('daniel.santos@church.test')
        ->assertSee('Temporary password for Daniel Santos');

    $createdUser = User::query()->where('email', 'daniel.santos@church.test')->firstOrFail();
    expect($createdUser->hasRole('cell_group_leader'))->toBeTrue()
        ->and($createdUser->church)->toBe('Hope Church')
        ->and($createdUser->needsOnboarding())->toBeTrue()
        ->and($caregroup->leaders()->where('users.id', $createdUser->id)->exists())->toBeTrue()
        ->and($approveReq->fresh()->status)->toBe(CellLeaderRequest::STATUS_APPROVED)
        ->and($approveReq->fresh()->created_user_id)->toBe($createdUser->id);

    // Double-approving is rejected cleanly without creating duplicate account.
    Livewire::actingAs($admin)
        ->test(CellLeaderRequestsQueue::class)
        ->call('approve', $approveReq->id)
        ->assertHasErrors(['review']);

    expect(User::query()->where('email', 'daniel.santos@church.test')->count())->toBe(1);

    // Admin returns request with remark, pastor edits and resubmits.
    Livewire::actingAs($admin)
        ->test(CellLeaderRequestsQueue::class)
        ->call('startReturn', $returnReq->id)
        ->set('returnRemark', 'Email domain is misspelled.')
        ->call('confirmReturn')
        ->assertHasNoErrors();

    expect($returnReq->fresh()->status)->toBe(CellLeaderRequest::STATUS_RETURNED)
        ->and($returnReq->fresh()->review_remark)->toBe('Email domain is misspelled.');

    Livewire::actingAs($pastor)
        ->test(PastorCellLeaders::class)
        ->call('startEdit', $returnReq->id)
        ->set('editEmail', 'hannah.lim@church.test')
        ->call('resubmit')
        ->assertHasNoErrors();

    expect($returnReq->fresh()->status)->toBe(CellLeaderRequest::STATUS_PENDING_REVIEW)
        ->and($returnReq->fresh()->email)->toBe('hannah.lim@church.test')
        ->and($returnReq->fresh()->review_remark)->toBeNull();

    // Student cannot access admin review queue.
    $this->actingAs($student)
        ->get(route('admin.queues.cell-leader-requests'))
        ->assertForbidden();
});

test('pastor can verify scoped fellowship attendance and cannot touch another church record', function (): void {
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $pastor = createPortalUser('pastor', 'pastor.fellow@test.local', 'Hope Church');
    $otherPastor = createPortalUser('pastor', 'other.fellow@test.local', 'Other Church');
    $student = createPortalUser('student', 'student.fellow@test.local');

    $mySchedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Hope Service',
        'scheduled_date' => now()->toDateString(),
        'church' => 'Hope Church',
    ]);
    $mySchedule->pastors()->attach($pastor->id);

    $otherSchedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Other Service',
        'scheduled_date' => now()->toDateString(),
        'church' => 'Other Church',
    ]);
    $otherSchedule->pastors()->attach($otherPastor->id);

    $myAttendance = FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $mySchedule->id,
        'attended' => true,
    ]);
    $otherAttendance = FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $otherSchedule->id,
        'attended' => true,
    ]);

    $this->actingAs($pastor)
        ->get(route('pastor.fellowship'))
        ->assertOk()
        ->assertSee('Hope Service')
        ->assertDontSee('Other Service');

    Livewire::actingAs($pastor)
        ->test(PastorFellowship::class)
        ->call('verify', $myAttendance->id)
        ->assertHasNoErrors();

    expect($myAttendance->fresh()->verified_by)->toBe($pastor->id)
        ->and($myAttendance->fresh()->verified_at)->not->toBeNull();

    Livewire::actingAs($pastor)
        ->test(PastorFellowship::class)
        ->call('undoVerify', $myAttendance->id)
        ->assertHasNoErrors();

    expect($myAttendance->fresh()->verified_at)->toBeNull();

    Livewire::actingAs($pastor)
        ->test(PastorFellowship::class)
        ->call('verify', $otherAttendance->id)
        ->assertStatus(404);
});

test('pastor can create and edit own fellowship schedule and cannot edit another church schedule', function (): void {
    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $pastor = createPortalUser('pastor', 'pastor.sched@test.local', 'Hope Church');
    $otherPastor = createPortalUser('pastor', 'other.sched@test.local', 'Other Church');

    $otherSchedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Other Church Night',
        'scheduled_date' => now()->addDays(5)->toDateString(),
        'church' => 'Other Church',
    ]);
    $otherSchedule->pastors()->attach($otherPastor->id);

    $this->actingAs($pastor)
        ->get(route('pastor.schedules'))
        ->assertOk()
        ->assertDontSee('Other Church Night');

    Livewire::actingAs($pastor)
        ->test(PastorSchedules::class)
        ->call('openCreate')
        ->set('title', 'Friday Youth Fellowship')
        ->set('scheduledDate', now()->addDays(4)->toDateString())
        ->set('startTime', '18:00')
        ->set('endTime', '20:00')
        ->set('location', 'Main Hall')
        ->call('save')
        ->assertHasNoErrors();

    $created = FellowshipSchedule::query()->where('title', 'Friday Youth Fellowship')->firstOrFail();
    expect($created->church)->toBe('Hope Church')
        ->and($created->academic_term_id)->toBe($term->id)
        ->and($created->pastors()->where('users.id', $pastor->id)->exists())->toBeTrue();

    Livewire::actingAs($pastor)
        ->test(PastorSchedules::class)
        ->call('openEdit', $created->id)
        ->set('title', 'Updated Youth Fellowship')
        ->call('save')
        ->assertHasNoErrors();

    expect($created->fresh()->title)->toBe('Updated Youth Fellowship');

    Livewire::actingAs($pastor)
        ->test(PastorSchedules::class)
        ->call('openEdit', $otherSchedule->id)
        ->assertStatus(404);
});

test('pastor scanner uses the cell-leader mobile app shell with fellowship recent scans link', function (): void {
    $pastor = createPortalUser('pastor', 'pastor.scanner@test.local', 'Hope Church');

    $this->actingAs($pastor)
        ->get(route('scholarship.attendance.terminal'))
        ->assertOk()
        ->assertSee('data-mobile-flat="true"', false)
        ->assertSee('data-mobile-scanner-summary', false)
        ->assertSee('data-mobile-scanner-recent', false)
        ->assertSee('data-mobile-tab-bar', false)
        ->assertSee(route('pastor.fellowship'), false);
});
