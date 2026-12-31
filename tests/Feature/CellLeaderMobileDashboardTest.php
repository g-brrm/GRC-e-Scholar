<?php

use App\Livewire\CellLeaderDashboard;
use App\Livewire\FellowshipCaregroup;
use App\Livewire\ReviewQueues\DevotionNotebookQueue;
use App\Livewire\ScholarshipAttendanceTerminal;
use App\Models\AcademicTerm;
use App\Models\Caregroup;
use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\FellowshipSchedule;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('cell leader dashboard shows assigned members weekly progress and pending devotions', function (): void {
    $term = AcademicTerm::factory()->create(['is_active' => true]);

    $leader = User::factory()->create(['status' => 'active', 'user_code' => null]);
    $leader->assignRole('cell_group_leader');

    $metStudent = User::factory()->create(['name' => 'Juan Dela Cruz', 'user_code' => 'GRC-201', 'status' => 'active']);
    $metStudent->assignRole('student');
    $pendingStudent = User::factory()->create(['name' => 'Maria Santos', 'user_code' => 'GRC-202', 'status' => 'active']);
    $pendingStudent->assignRole('student');

    $fellowship = FellowshipSchedule::create([
        'academic_term_id' => $term->id,
        'title' => 'Sunday Fellowship',
        'scheduled_date' => now()->toDateString(),
    ]);
    $caregroup = Caregroup::create([
        'fellowship_schedule_id' => $fellowship->id,
        'name' => 'Grace Cell Group',
    ]);
    $caregroup->leaders()->attach($leader->id);
    $caregroup->students()->attach([$metStudent->id, $pendingStudent->id]);

    CaregroupAttendance::create([
        'user_id' => $metStudent->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now('Asia/Manila')->toDateString(),
        'attended' => true,
        'verified_by' => $leader->id,
        'verified_at' => now(),
    ]);

    DevotionNotebook::create([
        'user_id' => $pendingStudent->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'status' => 'pending',
    ]);

    Livewire::actingAs($leader)
        ->test(CellLeaderDashboard::class)
        ->assertSee('data-mobile-cell-leader-dashboard', false)
        ->assertSee('Grace Cell Group')
        ->assertSee('1 of 2 members met this week')
        ->assertSee('Juan Dela Cruz')
        ->assertSee('Maria Santos');
});

test('non cell leader cannot access cell leader dashboard', function (): void {
    $student = User::factory()->create(['status' => 'active']);
    $student->assignRole('student');

    $this->actingAs($student)
        ->get(route('cell_leader.dashboard'))
        ->assertForbidden();
});

test('cell leader devotion, caregroup, and scanner render mobile layouts', function (): void {
    AcademicTerm::factory()->create(['is_active' => true]);

    $leader = User::factory()->create(['status' => 'active', 'user_code' => null]);
    $leader->assignRole('cell_group_leader');

    Livewire::actingAs($leader)
        ->test(DevotionNotebookQueue::class)
        ->assertSee('data-mobile-devotion-queue', false);

    Livewire::actingAs($leader)
        ->test(FellowshipCaregroup::class)
        ->assertSee('data-mobile-caregroup-queue', false);

    Livewire::actingAs($leader)
        ->test(ScholarshipAttendanceTerminal::class)
        ->assertSee('data-mobile-flat="true"', false)
        ->assertSee('Camera scanner')
        ->assertSee('Align scholar QR code')
        ->assertSee('data-mobile-scanner-summary', false)
        ->assertSee('data-mobile-scanner-recent', false);
});

test('cell leader home and caregroup tabs highlight on their target routes', function (): void {
    $leader = User::factory()->create(['status' => 'active', 'user_code' => null]);
    $leader->assignRole('cell_group_leader');

    $nav = app(\App\Services\NavigationService::class);
    $tabs = collect($nav->bottomTabsFor($leader))->keyBy('label');

    expect($tabs['Home']['routes'])->toContain('cell_leader.dashboard')
        ->and($tabs['Caregroup']['routes'])->toContain('admin.fellowship-caregroup');
});

test('login response sends department head and cell leader to their dedicated dashboards', function (): void {
    $loginResponse = app(\App\Http\Responses\LoginResponse::class);

    $deptHead = User::factory()->create(['status' => 'active', 'onboarding_completed_at' => now(), 'email_verified_at' => now()]);
    $deptHead->assignRole('department_head');
    $deptRequest = \Illuminate\Http\Request::create('/login', 'POST');
    $deptRequest->setUserResolver(fn () => $deptHead);
    expect($loginResponse->toResponse($deptRequest)->getTargetUrl())
        ->toBe(route('department_head.dashboard'));

    $leader = User::factory()->create(['status' => 'active', 'user_code' => null, 'onboarding_completed_at' => now(), 'email_verified_at' => now()]);
    $leader->assignRole('cell_group_leader');
    $leaderRequest = \Illuminate\Http\Request::create('/login', 'POST');
    $leaderRequest->setUserResolver(fn () => $leader);
    expect($loginResponse->toResponse($leaderRequest)->getTargetUrl())
        ->toBe(route('cell_leader.dashboard'));
});

test('admin dashboard redirects department head and cell leader to their dedicated dashboards', function (): void {
    $deptHead = User::factory()->create(['status' => 'active']);
    $deptHead->assignRole('department_head');

    Livewire::actingAs($deptHead)
        ->test(\App\Livewire\Dashboard::class)
        ->assertRedirect(route('department_head.dashboard', absolute: false));

    $leader = User::factory()->create(['status' => 'active', 'user_code' => null]);
    $leader->assignRole('cell_group_leader');

    Livewire::actingAs($leader)
        ->test(\App\Livewire\Dashboard::class)
        ->assertRedirect(route('cell_leader.dashboard', absolute: false));
});
