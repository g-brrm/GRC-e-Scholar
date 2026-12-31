<?php

use App\Livewire\AttendanceReviewTable;
use App\Livewire\FellowshipCaregroup;
use App\Livewire\FellowshipSchedules;
use App\Models\AcademicTerm;
use App\Models\Caregroup;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function fellowshipCaregroupUser(string $role, string $name): User
{
    $user = User::factory()->create([
        'name' => $name,
        'first_name' => $name,
        'last_name' => $role,
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    assignTestPrimaryRole($user, $role === 'admin' ? 'scholarship_head' : $role);

    return $user->fresh();
}

function navigationLabelsDeep(array $menu): array
{
    return collect($menu)
        ->flatMap(fn (array $item): array => [
            $item['label'] ?? null,
            ...navigationLabelsDeep($item['children'] ?? []),
        ])
        ->filter()
        ->values()
        ->all();
}

function fellowshipScheduleForStructure(): FellowshipSchedule
{
    return FellowshipSchedule::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'title' => 'Sunday Fellowship',
        'scheduled_date' => now()->addDay()->toDateString(),
        'start_time' => now()->addDay()->setTime(9, 0),
        'end_time' => now()->addDay()->setTime(11, 0),
        'location' => 'Main Hall',
    ]);
}

test('scholarship administrators and superadmins can open the unified structure module', function (): void {
    $head = fellowshipCaregroupUser('scholarship_head', 'Structure Head');

    $this->actingAs($head)
        ->get(route('admin.fellowship-caregroup'))
        ->assertOk()
        ->assertSee('Fellowship')
        ->assertSee('Add Schedule')
        ->assertSee('Add session');

    $superAdmin = fellowshipCaregroupUser('superadmin', 'Structure Superadmin');

    $this->actingAs($superAdmin)
        ->get(route('admin.fellowship-caregroup'))
        ->assertOk()
        ->assertSee('Fellowship', false)
        ->assertSee('Attendance Records');
});

test('attendance, sessions, and scanner access all sit in one table', function (): void {
    $superAdmin = fellowshipCaregroupUser('superadmin', 'Single Table Superadmin');

    $this->actingAs($superAdmin)
        ->get(route('admin.fellowship-caregroup'))
        ->assertOk()
        ->assertSee('id="attendance-records"', false)
        ->assertDontSee('id="sessions"', false)
        ->assertDontSee('id="scanners"', false)
        ->assertSee('Attendance Records')
        ->assertSee('Add session')
        ->assertSee('Add scanner')
        ->assertDontSee('Configured sessions')
        ->assertDontSee('showAttendanceQueueModal');
});

test('one attendance table lists fellowship and caregroup records and verifies them in place', function (): void {
    $superAdmin = fellowshipCaregroupUser('superadmin', 'Attendance Table Superadmin');
    $student = User::factory()->create([
        'name' => 'Pending Attendance Student',
        'user_code' => 'ATT-0001',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $schedule = fellowshipScheduleForStructure();

    $fellowshipRecord = FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
    ]);

    CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $schedule->academic_term_id,
        'meeting_date' => now()->toDateString(),
        'attended' => true,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(AttendanceReviewTable::class)
        ->assertSee('Pending Attendance Student')
        ->assertSee('Fellowship')
        ->assertSee('Caregroup')
        ->call('setContext', 'fellowship')
        ->assertSee('Pending Attendance Student')
        ->call('verify', 'fellowship', $fellowshipRecord->id)
        ->assertSee('Nothing pending in this context.');

    expect($fellowshipRecord->fresh()->verified_at)->not->toBeNull();
    expect(CaregroupAttendance::query()->whereNull('verified_at')->count())->toBe(1);
});

test('attendance review filters do not expose batch verification or clear controls', function (): void {
    $view = file_get_contents(resource_path('views/livewire/attendance-review-table.blade.php'));

    expect($view)
        ->not->toContain('wire:click="prepareApproveAllReady"')
        ->not->toContain('wire:click="clearFilters"');
});

test('schedule management is always visible inside the unified fellowship and caregroup module', function (): void {
    $operator = fellowshipCaregroupUser('admin', 'Inline Schedule Operator');

    $this->actingAs($operator)
        ->get(route('admin.fellowship-caregroup'))
        ->assertOk()
        ->assertDontSee('href="'.route('admin.fellowship-schedules').'"')
        ->assertSee('Activities')
        ->assertSee('Add Schedule')
        ->assertDontSee('Manage Fellowships');

    Livewire::actingAs($operator)
        ->test(FellowshipCaregroup::class)
        ->assertSee('Activities')
        ->assertSee('Add Schedule')
        ->assertDontSee('Manage Fellowships');
});

test('the unified module renders one activity list and opens group details in a side panel', function (): void {
    $superAdmin = fellowshipCaregroupUser('superadmin', 'Activity Admin');
    $schedule = fellowshipScheduleForStructure();
    $caregroup = Caregroup::query()->create([
        'fellowship_schedule_id' => $schedule->id,
        'name' => 'Caregroup Alpha',
    ]);

    $page = Livewire::actingAs($superAdmin)->test(FellowshipCaregroup::class);

    expect(substr_count($page->html(), 'Sunday Fellowship'))->toBe(1);

    $page->dispatch('fellowship-schedule-details-requested', scheduleId: $schedule->id)
        ->assertSet('selectedFellowshipId', $schedule->id)
        ->assertSet('showDetailsPanel', true)
        ->assertSee('Caregroup Alpha')
        ->assertSee('Manage people');
});

test('caregroup member assignment searches leaders and scholars on demand', function (): void {
    $superAdmin = fellowshipCaregroupUser('superadmin', 'Assignment Admin');
    $schedule = fellowshipScheduleForStructure();
    $caregroup = Caregroup::query()->create([
        'fellowship_schedule_id' => $schedule->id,
        'name' => 'Searchable Caregroup',
    ]);
    fellowshipCaregroupUser('student', 'Searchable Scholar');
    fellowshipCaregroupUser('student', 'Unrelated Scholar');
    fellowshipCaregroupUser('cell_group_leader', 'Searchable Leader');

    Livewire::actingAs($superAdmin)
        ->test(FellowshipCaregroup::class)
        ->call('openPeopleModal', $caregroup->id)
        ->assertSee('Search leaders and scholars')
        ->assertDontSee('Searchable Scholar')
        ->set('peopleSearch', 'Searchable')
        ->assertSee('Searchable Scholar')
        ->assertSee('Searchable Leader')
        ->assertDontSee('Unrelated Scholar');
});

test('activity list filters schedules by title, academic term, dates, and attendance records', function (): void {
    $superAdmin = fellowshipCaregroupUser('superadmin', 'Activity Filter Admin');
    $term = AcademicTerm::active();
    $matchingSchedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Scholarship Fellowship',
        'scheduled_date' => '2026-12-15',
        'start_time' => '2026-12-15 09:00:00',
        'end_time' => '2026-12-15 11:00:00',
        'location' => 'Main Hall',
    ]);
    $otherSchedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Community Gathering',
        'scheduled_date' => '2026-12-20',
        'start_time' => '2026-12-20 09:00:00',
        'end_time' => '2026-12-20 11:00:00',
        'location' => 'East Hall',
    ]);
    $student = fellowshipCaregroupUser('student', 'Attendance Scholar');
    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $matchingSchedule->id,
        'attended' => true,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(FellowshipSchedules::class, ['embedded' => true])
        ->set('search', 'Scholarship')
        ->assertSee('Scholarship Fellowship')
        ->assertDontSee('Community Gathering')
        ->set('search', '')
        ->set('dateFrom', '2026-12-16')
        ->assertDontSee('Scholarship Fellowship')
        ->assertSee('Community Gathering')
        ->set('dateFrom', '')
        ->set('attendanceFilter', 'no-records')
        ->assertDontSee('Scholarship Fellowship')
        ->assertSee('Community Gathering');
});

test('scholarship assistants keep the compact menu and can open their operational structure tools', function (): void {
    $operator = fellowshipCaregroupUser('scholarship_assistant', 'Scholarship Assistant');

    $labels = navigationLabelsDeep(collect(app(NavigationService::class)->menuFor($operator))
        ->flatMap(fn (array $group): array => $group['items'] ?? [])
        ->all());

    expect($labels)
        ->not->toContain('Fellowship & Caregroup', 'Fellowship Management', 'Caregroup Management', 'Pastors', 'Cell Group Leaders');

    $this->actingAs($operator)
        ->get(route('admin.fellowship-caregroup'))
        ->assertOk()
        ->assertSee('Fellowship');
});

test('management roles expose one fellowship and caregroup module', function (): void {
    foreach (['scholarship_head', 'scholarship_assistant'] as $role) {
        $operator = fellowshipCaregroupUser($role, 'Navigation '.$role);
        $labels = navigationLabelsDeep(collect(app(NavigationService::class)->menuFor($operator))
            ->flatMap(fn (array $group): array => $group['items'] ?? [])
            ->all());

        expect($labels)
            ->not->toContain('Fellowship Schedules', 'Fellowship Verify', 'Caregroup Records', 'Caregroup Verify')
            ->not->toContain('Fellowship Management', 'Caregroup Management', 'Pastors', 'Cell Group Leaders', 'Structure', 'Fellowship', 'Caregroup');
    }
});

test('structure screen assigns multiple pastors, leaders, and student members', function (): void {
    $admin = fellowshipCaregroupUser('admin', 'Structure Admin');
    $pastorOne = fellowshipCaregroupUser('pastor', 'Pastor One');
    $pastorTwo = fellowshipCaregroupUser('pastor', 'Pastor Two');
    $leaderOne = fellowshipCaregroupUser('cell_group_leader', 'Leader One');
    $leaderTwo = fellowshipCaregroupUser('cell_group_leader', 'Leader Two');
    $student = fellowshipCaregroupUser('student', 'Scholar One');
    $schedule = fellowshipScheduleForStructure();

    Livewire::actingAs($admin)
        ->test(FellowshipCaregroup::class)
        ->call('selectFellowship', $schedule->id)
        ->set('selectedPastorIds', [$pastorOne->id, $pastorTwo->id])
        ->call('savePastors')
        ->set('caregroupName', 'Caregroup Alpha')
        ->call('saveCaregroup')
        ->assertHasNoErrors();

    $caregroup = Caregroup::query()->where('name', 'Caregroup Alpha')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(FellowshipCaregroup::class)
        ->call('selectFellowship', $schedule->id)
        ->call('openPeopleModal', $caregroup->id)
        ->set('selectedLeaderIds', [$leaderOne->id, $leaderTwo->id])
        ->set('selectedStudentIds', [$student->id])
        ->call('savePeople')
        ->assertHasNoErrors();

    expect($schedule->fresh()->pastors->pluck('id')->sort()->values()->all())
        ->toBe([$pastorOne->id, $pastorTwo->id])
        ->and($caregroup->fresh()->leaders->pluck('id')->sort()->values()->all())
        ->toBe([$leaderOne->id, $leaderTwo->id])
        ->and($caregroup->fresh()->students->pluck('id')->all())
        ->toBe([$student->id]);
});

test('structure assignments reject users outside their role and duplicate caregroup names', function (): void {
    $admin = fellowshipCaregroupUser('admin', 'Validation Admin');
    $pastor = fellowshipCaregroupUser('pastor', 'Valid Pastor');
    $student = fellowshipCaregroupUser('student', 'Valid Scholar');
    $schedule = fellowshipScheduleForStructure();
    $caregroup = Caregroup::query()->create([
        'fellowship_schedule_id' => $schedule->id,
        'name' => 'Existing Caregroup',
    ]);

    Livewire::actingAs($admin)
        ->test(FellowshipCaregroup::class)
        ->call('selectFellowship', $schedule->id)
        ->set('selectedPastorIds', [$student->id])
        ->call('savePastors')
        ->assertHasErrors('selectedPastorIds');

    Livewire::actingAs($admin)
        ->test(FellowshipCaregroup::class)
        ->call('selectFellowship', $schedule->id)
        ->set('selectedPastorIds', [$pastor->id])
        ->call('savePastors')
        ->set('caregroupName', 'Existing Caregroup')
        ->call('saveCaregroup')
        ->assertHasErrors('caregroupName');

    Livewire::actingAs($admin)
        ->test(FellowshipCaregroup::class)
        ->call('selectFellowship', $schedule->id)
        ->call('openPeopleModal', $caregroup->id)
        ->set('selectedStudentIds', [$pastor->id])
        ->call('savePeople')
        ->assertHasErrors('selectedStudentIds');
});

test('non-superadmins cannot erase hidden protected assignments while saving visible structure', function (): void {
    $admin = fellowshipCaregroupUser('admin', 'Visible Admin');
    $visiblePastor = fellowshipCaregroupUser('pastor', 'Visible Pastor');
    $hiddenPastor = fellowshipCaregroupUser('superadmin', 'Protected Pastor');
    $visibleLeader = fellowshipCaregroupUser('cell_group_leader', 'Visible Leader');
    $hiddenLeader = fellowshipCaregroupUser('superadmin', 'Protected Leader');
    $visibleStudent = fellowshipCaregroupUser('student', 'Visible Scholar');
    $hiddenStudent = fellowshipCaregroupUser('superadmin', 'Protected Scholar');
    $schedule = fellowshipScheduleForStructure();
    $schedule->pastors()->attach($hiddenPastor->id);
    $caregroup = Caregroup::query()->create([
        'fellowship_schedule_id' => $schedule->id,
        'name' => 'Protected Caregroup',
    ]);
    $caregroup->leaders()->attach($hiddenLeader->id);
    $caregroup->students()->attach($hiddenStudent->id);

    Livewire::actingAs($admin)
        ->test(FellowshipCaregroup::class)
        ->call('selectFellowship', $schedule->id)
        ->set('selectedPastorIds', [$visiblePastor->id])
        ->call('savePastors')
        ->call('openPeopleModal', $caregroup->id)
        ->set('selectedLeaderIds', [$visibleLeader->id])
        ->set('selectedStudentIds', [$visibleStudent->id])
        ->call('savePeople');

    expect($schedule->fresh()->pastors->pluck('id')->sort()->values()->all())
        ->toBe([$visiblePastor->id, $hiddenPastor->id])
        ->and($caregroup->fresh()->leaders->pluck('id')->sort()->values()->all())
        ->toBe([$visibleLeader->id, $hiddenLeader->id])
        ->and($caregroup->fresh()->students->pluck('id')->sort()->values()->all())
        ->toBe([$visibleStudent->id, $hiddenStudent->id]);
});

test('fellowship schedules with caregroups cannot be deleted until structure is removed', function (): void {
    $admin = fellowshipCaregroupUser('admin', 'Delete Admin');
    $schedule = fellowshipScheduleForStructure();
    Caregroup::query()->create([
        'fellowship_schedule_id' => $schedule->id,
        'name' => 'Keep Me',
    ]);

    Livewire::actingAs($admin)
        ->test(FellowshipSchedules::class)
        ->call('confirmDelete', $schedule->id)
        ->call('proceedDelete')
        ->assertSet('showDeleteModal', true)
        ->assertHasErrors('delete');

    expect(FellowshipSchedule::query()->find($schedule->id))->not->toBeNull();
});
