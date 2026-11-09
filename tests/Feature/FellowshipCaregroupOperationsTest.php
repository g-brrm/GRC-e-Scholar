<?php

use App\Livewire\FellowshipCaregroup;
use App\Livewire\FellowshipSchedules;
use App\Models\AcademicTerm;
use App\Models\Caregroup;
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

    $user->assignRole($role);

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

test('admin and superadmin can open the unified structure module', function (): void {
    foreach (['admin', 'superadmin'] as $index => $role) {
        $operator = fellowshipCaregroupUser($role, 'Structure Operator '.$index);

        $this->actingAs($operator)
            ->get(route('admin.fellowship-caregroup'))
            ->assertOk()
            ->assertSee('Fellowship & Caregroup');
    }
});

test('scholarship operators keep the compact menu and cannot open structure management', function (): void {
    $operator = fellowshipCaregroupUser('scholarship_assistant', 'Scholarship Assistant');

    $labels = navigationLabelsDeep(collect(app(NavigationService::class)->menuFor($operator))
        ->flatMap(fn (array $group): array => $group['items'] ?? [])
        ->all());

    expect($labels)
        ->not->toContain('Fellowship & Caregroup', 'Fellowship Management', 'Caregroup Management', 'Pastors', 'Cell Group Leaders');

    $this->actingAs($operator)
        ->get(route('admin.fellowship-caregroup'))
        ->assertForbidden();
});

test('management roles expose fellowship and caregroup modules directly', function (): void {
    foreach (['admin', 'superadmin'] as $role) {
        $operator = fellowshipCaregroupUser($role, 'Navigation '.$role);
        $labels = navigationLabelsDeep(collect(app(NavigationService::class)->menuFor($operator))
            ->flatMap(fn (array $group): array => $group['items'] ?? [])
            ->all());

        expect($labels)
            ->toContain('Fellowship & Caregroup', 'Fellowship Schedules', 'Caregroup Records')
            ->not->toContain('Fellowship Management', 'Caregroup Management', 'Pastors', 'Cell Group Leaders');
        expect($labels)->not->toContain('Structure', 'Fellowship', 'Caregroup');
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
    $hiddenPastor->assignRole('pastor');
    $visibleLeader = fellowshipCaregroupUser('cell_group_leader', 'Visible Leader');
    $hiddenLeader = fellowshipCaregroupUser('superadmin', 'Protected Leader');
    $hiddenLeader->assignRole('cell_group_leader');
    $visibleStudent = fellowshipCaregroupUser('student', 'Visible Scholar');
    $hiddenStudent = fellowshipCaregroupUser('superadmin', 'Protected Scholar');
    $hiddenStudent->assignRole('student');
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
