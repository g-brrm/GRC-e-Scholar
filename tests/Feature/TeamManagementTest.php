<?php

use App\Enums\TeamRole;
use App\Livewire\Teams;
use App\Models\Team;
use App\Models\User;
use App\Services\ImportTemplateService;
use Database\Seeders\DefaultSuperAdminSeeder;
use Database\Seeders\InitializeSuperAdminTeamSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function teamManagementAdminUser(string $code = 'TEAM-ADMIN'): User
{
    $user = User::factory()->create([
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    $user->assignRole('admin');

    return $user->fresh();
}

/**
 * @param  array<int, array<int, string>>  $rows
 */
function createTeamRosterSpreadsheetUpload(string $fileName, array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();

    foreach ($rows as $rowIndex => $row) {
        foreach ($row as $columnIndex => $value) {
            $column = Coordinate::stringFromColumnIndex($columnIndex + 1);
            $sheet->setCellValue($column.($rowIndex + 1), $value);
        }
    }

    $writer = Str::endsWith(Str::lower($fileName), '.csv')
        ? new Csv($spreadsheet)
        : new Xlsx($spreadsheet);

    ob_start();
    $writer->save('php://output');
    $content = ob_get_clean();
    $spreadsheet->disconnectWorksheets();

    return UploadedFile::fake()->createWithContent($fileName, $content);
}

test('the default super admin is assigned to the reference team', function (): void {
    $this->seed(DefaultSuperAdminSeeder::class);

    $superAdmin = User::query()
        ->where('email', 'superadmin@grc-attendance.local')
        ->firstOrFail();
    $team = Team::query()->where('slug', 'super-admin-team')->firstOrFail();

    expect($superAdmin->current_team_id)->toBe($team->id)
        ->and($superAdmin->teams()->whereKey($team->id)->exists())->toBeTrue()
        ->and($team->name)->toBe('Super Admin Team');
});

test('an existing super admin is assigned without replacing their profile', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Ian Gabriel Tongol',
        'user_code' => 'GRC-SA-LEGACY',
    ]);
    $superAdmin->assignRole('superadmin');

    $this->seed(InitializeSuperAdminTeamSeeder::class);

    expect($superAdmin->fresh()->name)->toBe('Ian Gabriel Tongol')
        ->and($superAdmin->fresh()->currentTeam?->name)->toBe('Super Admin Team');
});

test('team management renders the queueing table contract', function (): void {
    $admin = teamManagementAdminUser();
    $team = Team::factory()->create();
    $team->members()->attach($admin->id, ['role' => TeamRole::Owner]);

    $response = $this->actingAs($admin)
        ->get(route('teams'));

    $response
        ->assertOk()
        ->assertSee('data-team-management', false)
        ->assertSee('Teams')
        ->assertSee('data-flux-table', false)
        ->assertSee('admin-user-cell', false)
        ->assertSee('Actions');
});

test('admin can create a team and becomes its owner', function (): void {
    $admin = teamManagementAdminUser('TEAM-CREATOR');

    Livewire::actingAs($admin)
        ->test(Teams::class)
        ->set('teamName', 'Scholar Operations')
        ->call('createTeam')
        ->assertHasNoErrors();

    $team = Team::query()->where('name', 'Scholar Operations')->firstOrFail();
    $membership = $team->members()->whereKey($admin->id)->firstOrFail()->pivot;

    expect($admin->fresh()->current_team_id)->toBe($team->id)
        ->and($membership->role)->toBe(TeamRole::Owner);
});

test('team owner can add and remove a member', function (): void {
    $owner = teamManagementAdminUser('TEAM-OWNER');
    $member = User::factory()->create(['user_code' => 'TEAM-MEMBER']);
    $member->assignRole('student');

    Livewire::actingAs($owner)
        ->test(Teams::class)
        ->set('teamName', 'Attendance Operations')
        ->call('createTeam')
        ->assertHasNoErrors();

    $team = Team::query()->where('name', 'Attendance Operations')->firstOrFail();

    $component = Livewire::actingAs($owner)
        ->test(Teams::class)
        ->call('manageMembers', $team->id)
        ->set('memberId', (string) $member->id)
        ->call('addMember')
        ->assertHasNoErrors();

    expect($member->fresh()->current_team_id)->toBe($team->id);

    $component
        ->call('removeMember', $member->id)
        ->assertHasNoErrors();

    expect($team->fresh()->members()->whereKey($member->id)->exists())->toBeFalse()
        ->and($member->fresh()->current_team_id)->toBeNull();
});

test('team member management paginates and filters the selected team roster', function (): void {
    $owner = User::factory()->create([
        'name' => 'ZZZ Team Owner',
        'user_code' => 'TEAM-PAGE-OWNER',
    ]);
    $owner->assignRole('admin');

    Livewire::actingAs($owner)
        ->test(Teams::class)
        ->set('teamName', 'Large Roster Team')
        ->call('createTeam');

    $team = Team::query()->where('name', 'Large Roster Team')->firstOrFail();

    foreach (range(1, 12) as $number) {
        $member = User::factory()->create([
            'name' => sprintf('Roster Member %02d', $number),
            'user_code' => sprintf('ROSTER-%02d', $number),
        ]);
        $member->assignRole('student');
        $team->members()->attach($member->id, ['role' => TeamRole::Member->value]);
    }

    Livewire::actingAs($owner)
        ->test(Teams::class)
        ->call('manageMembers', $team->id)
        ->assertSet('showMembersModal', true)
        ->assertSee('data-team-members-modal', false)
        ->assertDontSee('grc-team-members-modal-frame', false)
        ->assertSee('Manage Members — Large Roster Team')
        ->assertSee('Export CSV')
        ->assertSee('Search members or type name / ID to add...')
        ->assertDontSee('Search active users')
        ->assertDontSee('Search team members')
        ->assertSee('Roster Member 01')
        ->assertDontSee('Roster Member 12')
        ->set('memberSearch', 'Roster Member 12')
        ->assertSee('Roster Member 12')
        ->assertDontSee('Roster Member 01')
        ->set('memberSearch', '')
        ->set('memberRoleFilter', TeamRole::Owner->value)
        ->assertSee('ZZZ Team Owner')
        ->assertDontSee('Roster Member 01')
        ->call('closeMembers')
        ->assertSet('showMembersModal', false);
});

test('team member picker searches active users before they are added', function (): void {
    $owner = teamManagementAdminUser('TEAM-PICKER-OWNER');
    $team = Team::factory()->create(['name' => 'Member Picker Team']);
    $team->members()->attach($owner->id, ['role' => TeamRole::Owner->value]);

    $student = User::factory()->create([
        'name' => 'Student Search Match',
        'user_code' => 'STU-TEAM-SEARCH',
        'status' => 'active',
    ]);
    $student->assignRole('student');

    User::factory()->create([
        'name' => 'Different Student',
        'user_code' => 'STU-OTHER',
        'status' => 'active',
    ])->assignRole('student');

    Livewire::actingAs($owner)
        ->test(Teams::class)
        ->call('manageMembers', $team->id)
        ->set('memberSearch', 'STU-TEAM-SEARCH')
        ->assertSee('Student Search Match')
        ->assertDontSee('Different Student')
        ->call('selectMember', $student->id)
        ->assertSet('memberId', (string) $student->id)
        ->call('addMember')
        ->assertHasNoErrors();

    expect($team->members()->whereKey($student->id)->exists())->toBeTrue()
        ->and($student->fresh()->current_team_id)->toBe($team->id);
});

test('students are automatically assigned their team and cannot switch it themselves', function (): void {
    $student = User::factory()->create([
        'user_code' => 'TEAM-STUDENT',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $student->assignRole('student');
    $team = Team::factory()->create(['name' => 'Erudite']);
    $team->members()->attach($student->id, ['role' => TeamRole::Member->value]);

    $this->actingAs($student)
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('data-test="student-assigned-team"', false)
        ->assertSee('Erudite')
        ->assertDontSee('data-test="team-switcher-trigger"', false);

    expect($student->fresh()->current_team_id)->toBe($team->id);

    Livewire::actingAs($student)
        ->test('team-switcher')
        ->call('switchTeam', $team->slug)
        ->assertForbidden();
});

test('scholarship staff cannot see or manage superadmins in teams', function (): void {
    $staff = User::factory()->create([
        'name' => 'Scholarship Assistant',
        'user_code' => 'SCH-TEAM-STAFF',
    ]);
    assignTestPrimaryRole($staff, 'scholarship_assistant');

    $superAdmin = User::factory()->create([
        'name' => 'System Owner Account',
        'email' => 'system-owner@example.test',
        'user_code' => 'SCH-TEAM-SUPERADMIN',
    ]);
    $superAdmin->assignRole('superadmin');

    $team = Team::factory()->create(['name' => 'Restricted Operations Team']);
    $team->members()->attach($superAdmin->id, ['role' => TeamRole::Owner]);
    $superAdminTeam = Team::factory()->create([
        'name' => 'Super Admin Team',
        'slug' => Team::SUPER_ADMIN_TEAM_SLUG,
        'is_personal' => true,
    ]);
    $superAdminTeam->members()->attach($superAdmin->id, ['role' => TeamRole::Owner]);
    $superAdminTeam->members()->attach($staff->id, ['role' => TeamRole::Member]);

    $this->actingAs($staff)
        ->get(route('teams'))
        ->assertOk()
        ->assertDontSee($superAdminTeam->name);

    Livewire::actingAs($staff)
        ->test(Teams::class)
        ->assertDontSee($superAdminTeam->name)
        ->call('manageMembers', $team->id)
        ->assertDontSee($superAdmin->name)
        ->assertDontSee($superAdmin->email)
        ->set('memberId', (string) $superAdmin->id)
        ->call('addMember')
        ->assertForbidden();

    Livewire::actingAs($staff)
        ->test(Teams::class)
        ->call('manageMembers', $team->id)
        ->call('updateMemberRole', $superAdmin->id, TeamRole::Member->value)
        ->assertForbidden();

    Livewire::actingAs($staff)
        ->test(Teams::class)
        ->call('manageMembers', $team->id)
        ->call('removeMember', $superAdmin->id)
        ->assertForbidden();

    Livewire::actingAs($staff)
        ->test(Teams::class)
        ->call('manageMembers', $superAdminTeam->id)
        ->assertForbidden();

    Livewire::actingAs($staff)
        ->test(Teams::class)
        ->call('switchTeam', $superAdminTeam->id)
        ->assertForbidden();
});

test('scholarship staff can import a team roster and connect existing students', function (): void {
    $staff = User::factory()->create([
        'name' => 'Bianca Fajardo',
        'user_code' => 'SCH-HEAD',
    ]);
    assignTestPrimaryRole($staff, 'scholarship_head');

    $students = collect([
        ['name' => 'Ian Tongol', 'user_code' => 'STU-001'],
        ['name' => 'Maria Santos', 'user_code' => 'STU-002'],
    ])->map(function (array $attributes): User {
        $student = User::factory()->create($attributes);
        $student->assignRole('student');

        return $student;
    });

    $file = createTeamRosterSpreadsheetUpload('team-roster.xlsx', [
        ['Team Name', 'Student Name', 'Student ID'],
        ['IT Scholars', 'Ian Tongol', 'STU-001'],
        ['IT Scholars', 'Maria Santos', 'STU-002'],
    ]);

    Livewire::actingAs($staff)
        ->test(Teams::class)
        ->set('teamImportFile', $file)
        ->call('processTeamImport')
        ->assertHasNoErrors()
        ->assertSet('showTeamImportModal', false)
        ->assertSee('2 students connected');

    $team = Team::query()->where('slug', 'it-scholars')->firstOrFail();

    expect($team->members()->pluck('users.id')->all())
        ->toEqualCanonicalizing([...$students->pluck('id')->all(), $staff->id])
        ->and($team->memberships()->where('user_id', $staff->id)->value('role'))
        ->toBe(TeamRole::Owner)
        ->and($students->map(fn (User $student): ?int => $student->fresh()->current_team_id)->all())
        ->toBe([$team->id, $team->id]);
});

test('team import modal offers a downloadable excel template with simple columns', function (): void {
    $staff = User::factory()->create(['user_code' => 'SCH-TEAM-TEMPLATE']);
    assignTestPrimaryRole($staff, 'scholarship_head');

    expect(app(ImportTemplateService::class)->templateHeaders('team'))
        ->toBe(['Team Name', 'Student Name', 'Student ID']);

    Livewire::actingAs($staff)
        ->test(Teams::class)
        ->call('openTeamImportModal')
        ->assertSee('One student per row')
        ->assertSee('Repeat the team name for each student assigned to that team')
        ->call('downloadTeamImportTemplate')
        ->assertFileDownloaded('team-list-template.xlsx');
});

test('team roster import skips duplicates and reports invalid student rows', function (): void {
    $staff = User::factory()->create([
        'name' => 'Sean Lim',
        'user_code' => 'SCH-ASSISTANT',
    ]);
    assignTestPrimaryRole($staff, 'scholarship_assistant');

    $student = User::factory()->create([
        'name' => 'Ian Tongol',
        'user_code' => 'STU-001',
    ]);
    $student->assignRole('student');

    $team = Team::factory()->create(['name' => 'IT Scholars']);
    $team->members()->attach($student->id, ['role' => TeamRole::Member->value]);

    $file = createTeamRosterSpreadsheetUpload('team-roster-invalid.csv', [
        ['team_name', 'student_number', 'student_name'],
        ['IT Scholars', 'STU-001', 'Ian Tongol'],
        ['IT Scholars', 'STU-001', 'Ian Tongol'],
        ['IT Scholars', 'STU-404', 'Missing Student'],
        ['IT Scholars', 'STU-001', 'Wrong Student Name'],
        ['Super Admin Team', 'STU-001', 'Ian Tongol'],
    ]);

    Livewire::actingAs($staff)
        ->test(Teams::class)
        ->set('teamImportFile', $file)
        ->call('processTeamImport')
        ->assertHasNoErrors()
        ->assertSet('showTeamImportModal', false)
        ->assertSee('2 duplicates skipped')
        ->assertSee('3 rows failed');

    $errors = Livewire::actingAs($staff)
        ->test(Teams::class)
        ->set('teamImportFile', $file)
        ->call('processTeamImport')
        ->get('teamImportErrors');

    $errorText = implode("\n", $errors);

    expect($errorText)
        ->toContain('Row 4')
        ->toContain('Row 5')
        ->toContain('Row 6')
        ->and(Team::query()->where('slug', Team::SUPER_ADMIN_TEAM_SLUG)->exists())->toBeFalse();
});

test('team roster import requires a student name column', function (): void {
    $staff = User::factory()->create(['user_code' => 'SCH-IMPORT-HEAD']);
    assignTestPrimaryRole($staff, 'scholarship_head');

    $file = createTeamRosterSpreadsheetUpload('team-roster-missing-name.csv', [
        ['team_name', 'student_number'],
        ['IT Scholars', 'STU-001'],
    ]);

    Livewire::actingAs($staff)
        ->test(Teams::class)
        ->set('teamImportFile', $file)
        ->call('processTeamImport')
        ->assertHasErrors(['teamImportFile'])
        ->assertSee('The uploaded file is missing required header: student_name');
});

test('team roster import rejects ambiguous normalized student numbers', function (): void {
    $staff = User::factory()->create(['user_code' => 'SCH-IMPORT-ASSISTANT']);
    assignTestPrimaryRole($staff, 'scholarship_assistant');

    foreach ([
        ['name' => 'Ian Tongol', 'user_code' => 'STU-001'],
        ['name' => 'Maria Santos', 'user_code' => 'STU001'],
    ] as $attributes) {
        $student = User::factory()->create($attributes);
        $student->assignRole('student');
    }

    $file = createTeamRosterSpreadsheetUpload('team-roster-ambiguous.csv', [
        ['team_name', 'student_number', 'student_name'],
        ['Ambiguous Team', 'STU 001', 'Ian Tongol'],
    ]);

    $component = Livewire::actingAs($staff)
        ->test(Teams::class)
        ->set('teamImportFile', $file)
        ->call('processTeamImport')
        ->assertHasNoErrors()
        ->assertSee('1 row failed');

    expect(implode("\n", $component->get('teamImportErrors')))
        ->toContain('matches multiple existing student accounts')
        ->and(Team::query()->where('slug', 'ambiguous-team')->exists())->toBeFalse();
});

test('team roster import rejects team names without a slugable value', function (): void {
    $staff = User::factory()->create(['user_code' => 'SCH-IMPORT-HEAD-2']);
    assignTestPrimaryRole($staff, 'scholarship_head');

    $student = User::factory()->create([
        'name' => 'Ian Tongol',
        'user_code' => 'STU-001',
    ]);
    $student->assignRole('student');

    $file = createTeamRosterSpreadsheetUpload('team-roster-invalid-team.csv', [
        ['team_name', 'student_number', 'student_name'],
        ['!!!', 'STU-001', 'Ian Tongol'],
    ]);

    $component = Livewire::actingAs($staff)
        ->test(Teams::class)
        ->set('teamImportFile', $file)
        ->call('processTeamImport')
        ->assertHasNoErrors()
        ->assertSee('1 row failed');

    expect(implode("\n", $component->get('teamImportErrors')))
        ->toContain('must include at least one letter or number')
        ->and(Team::query()->where('name', '!!!')->exists())->toBeFalse();
});

test('team roster import rejects duplicate required headers', function (): void {
    $staff = User::factory()->create(['user_code' => 'SCH-IMPORT-HEAD-3']);
    assignTestPrimaryRole($staff, 'scholarship_head');

    $file = createTeamRosterSpreadsheetUpload('team-roster-duplicate-header.csv', [
        ['team_name', 'team_name', 'student_number', 'student_name'],
        ['Team A', 'Team B', 'STU-001', 'Ian Tongol'],
    ]);

    Livewire::actingAs($staff)
        ->test(Teams::class)
        ->set('teamImportFile', $file)
        ->call('processTeamImport')
        ->assertHasErrors(['teamImportFile'])
        ->assertSee('duplicate required header: team_name');

    expect(Team::query()->whereIn('name', ['Team A', 'Team B'])->exists())->toBeFalse();
});

test('clearSelection resets selected teams and selectPage state', function (): void {
    $superAdmin = User::factory()->create(['user_code' => 'TEAM-CLEAR-001']);
    $superAdmin->assignRole('superadmin');
    $team = Team::factory()->create(['name' => 'Clear Selection Team']);

    Livewire::actingAs($superAdmin)
        ->test(Teams::class)
        ->set('selectedTeamIds', [$team->id])
        ->set('selectPage', true)
        ->call('clearSelection')
        ->assertSet('selectedTeamIds', [])
        ->assertSet('selectPage', false);
});
