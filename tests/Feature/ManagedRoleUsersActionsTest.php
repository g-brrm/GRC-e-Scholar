<?php

use App\Livewire\Students;
use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createSuperAdmin(): User
{
    $user = User::factory()->create([
        'first_name' => 'Super',
        'last_name' => 'Admin',
        'name' => 'Super Admin',
        'user_code' => 'SAD-0001',
        'status' => 'active',
        'scholarship_position' => 'scholar_head',
    ]);

    $user->assignRole('admin');

    return $user;
}

/**
 * @param  array<int, array<int, string>>  $rows
 */
function createSpreadsheetUpload(string $fileName, array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();

    foreach ($rows as $rowIndex => $row) {
        foreach ($row as $colIndex => $value) {
            $columnLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($columnLetter.($rowIndex + 1), $value);
        }
    }

    $isCsv = Str::endsWith(Str::lower($fileName), '.csv');

    if ($isCsv) {
        $writer = new Csv($spreadsheet);
    } else {
        $writer = new Xlsx($spreadsheet);
    }

    ob_start();
    $writer->save('php://output');
    $content = ob_get_clean();

    $spreadsheet->disconnectWorksheets();

    return UploadedFile::fake()->createWithContent($fileName, $content);
}

test('students page shows toolbar buttons and qr row action', function () {
    $superAdmin = createSuperAdmin();

    $student = User::factory()->create([
        'first_name' => 'Sample',
        'last_name' => 'Student',
        'name' => 'Sample Student',
        'status' => 'active',
        'user_code' => 'USR-0091',
    ]);
    $student->assignRole('student');
    $student->academicTerms()->attach(AcademicTerm::activeId());

    $response = $this->actingAs($superAdmin)->get(route('students'));

    $response
        ->assertOk()
        ->assertSee('Import Students')
        ->assertSee('Latest Import Status')
        ->assertSee('Download Excel Template')
        ->assertSee('CSV')
        ->assertSee('Download Guide')
        ->assertSee('QR Code')
        ->assertSee('Reset Password');
});

test('managed user dropdown can reset a student password with the generated temporary password', function (): void {
    $superAdmin = createSuperAdmin();

    $student = User::factory()->create([
        'last_name' => 'Dela Cruz',
        'user_code' => 'GRC-101',
        'password' => 'old-student-password',
        'status' => 'active',
    ]);
    $student->assignRole('student');
    $student->academicTerms()->attach(AcademicTerm::activeId());

    $component = Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->call('confirmResetUserPassword', $student->id)
        ->assertSet('showResetUserPasswordModal', true)
        ->call('proceedResetUserPassword')
        ->assertSee('Temporary Password')
        ->assertSee('data-temporary-password="DelacruzGRC101"', false)
        ->assertSee("navigator.clipboard.writeText(\$el.closest('[data-temporary-password]')?.dataset.temporaryPassword ?? '')", false)
        ->assertSet('showGeneratedPasswordModal', true)
        ->assertSet('generatedPassword', 'DelacruzGRC101')
        ->assertSet('showResetUserPasswordModal', false)
        ->call('closeGeneratedPasswordModal')
        ->assertSet('showGeneratedPasswordModal', false)
        ->assertSet('generatedPassword', '');

    expect(Hash::check('old-student-password', $student->fresh()->password))->toBeFalse()
        ->and(Hash::check('DelacruzGRC101', $student->fresh()->password))->toBeTrue();
});

test('password reset uses LastnameGRCYYYY format for email-only roles without user code', function (): void {
    $superAdmin = createSuperAdmin();
    $expected = 'DelacruzGRC'.now()->format('Y');

    foreach (['cell_group_leader', 'pastor'] as $role) {
        $target = User::factory()->create([
            'last_name' => 'Dela Cruz',
            'user_code' => null,
            'password' => 'old-password',
            'status' => 'active',
        ]);
        $target->assignRole($role);

        $temporaryPassword = app(\App\Services\UserPasswordResetService::class)->reset($target, $superAdmin);

        expect($temporaryPassword)->toBe($expected)
            ->and(Hash::check($expected, $target->fresh()->password))->toBeTrue();
    }
});

test('managed user action dropdown can reset a user email for re-onboarding', function (): void {
    $superAdmin = createSuperAdmin();

    $student = User::factory()->create([
        'email' => 'student@example.test',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
        'status' => 'active',
        'user_code' => 'GRC-EMAIL-101',
    ]);
    $student->assignRole('student');
    $student->academicTerms()->attach(AcademicTerm::activeId());

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->assertSee('Reset Email')
        ->call('confirmResetUserEmail', $student->id)
        ->assertSet('showResetUserEmailModal', true)
        ->call('proceedResetUserEmail')
        ->assertHasNoErrors()
        ->assertSet('showResetUserEmailModal', false);

    expect($student->fresh()->email)->toBeNull()
        ->and($student->fresh()->email_verified_at)->toBeNull()
        ->and($student->fresh()->onboarding_completed_at)->toBeNull();
});

test('students template downloads support excel and csv fallback', function (): void {
    $superAdmin = createSuperAdmin();

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->call('downloadTemplate')
        ->assertFileDownloaded('student-import-template.xlsx');

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->call('downloadCsvTemplate')
        ->assertFileDownloaded('student-import-template.csv');
});

test('students status filter limits records by selected status', function () {
    $superAdmin = createSuperAdmin();
    $activeTermId = AcademicTerm::activeId();

    $activeStudent = User::factory()->create([
        'first_name' => 'Active',
        'last_name' => 'Student',
        'name' => 'Active Student',
        'status' => 'active',
        'user_code' => 'STU-ACTIVE-01',
    ]);
    $activeStudent->assignRole('student');
    $activeStudent->academicTerms()->attach($activeTermId);

    $inactiveStudent = User::factory()->create([
        'first_name' => 'Inactive',
        'last_name' => 'Student',
        'name' => 'Inactive Student',
        'status' => 'inactive',
        'user_code' => 'STU-INACTIVE-01',
    ]);
    $inactiveStudent->assignRole('student');
    $inactiveStudent->academicTerms()->attach($activeTermId);

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->call('setFilter', 'statusFilter', 'inactive')
        ->assertSet('statusFilter', 'inactive')
        ->assertSee('Inactive Student')
        ->assertDontSee('Active Student');
});

test('admin head can open and download qr code for managed user', function () {
    $superAdmin = createSuperAdmin();

    $student = User::factory()->create([
        'first_name' => 'QR',
        'last_name' => 'Student',
        'name' => 'QR Student',
        'status' => 'active',
        'user_code' => 'USR-1001',
    ]);
    $student->assignRole('student');

    $showResponse = $this->actingAs($superAdmin)->get(route('users.qr.show', $student));

    $showResponse
        ->assertOk()
        ->assertSee('Attendance QR')
        ->assertSee('USR-1001')
        ->assertSee('<svg', false);

    $downloadResponse = $this->actingAs($superAdmin)->get(route('users.qr.download', $student));

    $downloadResponse
        ->assertOk()
        ->assertHeader('content-type', 'image/svg+xml; charset=UTF-8');
});

test('superadmin can open and download a managed student scholarship qr code', function (): void {
    $superAdmin = User::factory()->create([
        'first_name' => 'Technical',
        'last_name' => 'Admin',
        'name' => 'Technical Admin',
        'user_code' => 'TECH-QR-01',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $student = User::factory()->create([
        'first_name' => 'QR',
        'last_name' => 'Student',
        'name' => 'QR Student',
        'status' => 'active',
        'user_code' => 'USR-1002',
    ]);
    $student->assignRole('student');

    $this->actingAs($superAdmin)
        ->get(route('users.qr.show', $student))
        ->assertOk()
        ->assertSee('USR-1002');

    $this->actingAs($superAdmin)
        ->get(route('users.qr.download', $student))
        ->assertOk()
        ->assertHeader('content-type', 'image/svg+xml; charset=UTF-8');
});

test('students import accepts xlsx files and stores latest import status', function () {
    $superAdmin = createSuperAdmin();

    $term = AcademicTerm::query()->firstOrCreate([
        'academic_year_start' => 2026,
        'academic_year_end' => 2027,
        'semester' => '1st Semester',
    ], [
        'is_active' => true,
    ]);

    Department::query()->firstOrCreate([
        'name' => 'IT Department',
    ]);

    $file = createSpreadsheetUpload('students.xlsx', [
        ['student_number', 'name', 'year_level', 'course_program', 'scholarship_type'],
        ['STU-0901', 'CRUZ, JUAN DELA', '1ST', 'IT Department', 'MLALAF'],
    ]);

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->set('importFile', $file)
        ->call('processImport')
        ->assertSet('showImportModal', false)
        ->assertSet('toolbarMessage', 'Import finished for students: 1 created, 0 updated, 0 skipped, 0 failed.');

    $importedStudent = User::query()->where('user_code', 'STU-0901')->first();

    expect($importedStudent)->not->toBeNull();
    expect($importedStudent?->hasRole('student'))->toBeTrue();
    expect($importedStudent?->added_academic_term_id)->toBe($term->id);

    $statusRow = SystemSetting::query()->where('key', 'imports.student.latest_status')->first();

    expect($statusRow)->not->toBeNull();

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->call('showLatestImportStatus')
        ->assertSee('Last import');
});

test('students import reports row and column failures for invalid rows and duplicates', function (): void {
    $superAdmin = createSuperAdmin();

    Department::query()->create([
        'name' => 'IT Department',
        'code' => 'IT',
    ]);

    $file = createSpreadsheetUpload('students-invalid.xlsx', [
        ['student_number', 'name', 'year_level', 'course_program', 'scholarship_type'],
        ['STU-FAIL-01', '', 'pending', 'Unknown Department', ''],
        ['STU-FAIL-01', 'SANTOS, MARIA', '1ST', 'IT Department', ''],
    ]);

    $component = Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->set('importFile', $file)
        ->call('processImport')
        ->assertSet('showImportModal', false);

    expect($component->get('toolbarMessage'))->toContain('0 created, 0 updated, 0 skipped, 2 failed');
    expect($component->get('importErrors'))->toContain(
        'Row 2, column name: The Name column is required.',
        'Row 2, column year_level: Year Level must be 1ST, 2ND, 3RD, 4TH, 5TH, or EXIT.',
        'Row 2, column course_program: Course/Program not found. Ensure the department exists with this exact name.',
        'Row 3, column student_number: Duplicate student number detected in the uploaded file.',
    );
});

test('students import rejects spreadsheets with broken headers or no data rows', function (): void {
    $superAdmin = createSuperAdmin();

    $brokenHeaderFile = createSpreadsheetUpload('students-broken-header.xlsx', [
        ['student_number', 'year_level', 'course_program'],
        ['Juan', 'Dela', 'juan@school.local'],
    ]);

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->set('importFile', $brokenHeaderFile)
        ->call('processImport')
        ->assertHasErrors(['importFile']);

    $emptyDataFile = createSpreadsheetUpload('students-empty.xlsx', [
        ['student_number', 'name', 'year_level', 'course_program', 'scholarship_type'],
    ]);

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->set('importFile', $emptyDataFile)
        ->call('processImport')
        ->assertHasErrors(['importFile']);
});

test('employee creation validates valid department and academic term ids', function (): void {
    $superAdmin = createSuperAdmin();

    $department = Department::query()->create(['name' => 'Engineering']);
    $term = AcademicTerm::query()->firstOrCreate([
        'academic_year_start' => 2026,
        'academic_year_end' => 2027,
        'semester' => '1st Semester',
    ], [
        'is_active' => true,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->call('openCreateModal')
        ->assertSet('showUserModal', true)
        ->set('firstName', 'Jane')
        ->set('lastName', 'Doe')
        ->set('userCode', 'EMP-VALID-01')
        ->set('departmentId', (string) $department->id)
        ->set('addedAcademicTermId', (string) $term->id)
        ->call('saveUser')
        ->assertHasNoErrors(['departmentId', 'addedAcademicTermId'])
        ->assertSet('showUserModal', false);

    $created = User::query()->where('user_code', 'EMP-VALID-01')->first();
    expect($created)->not->toBeNull();
    expect($created?->department_id)->toBe($department->id);
    expect($created?->added_academic_term_id)->toBe($term->id);
});

test('employee creation rejects non-existent department and academic term ids', function (): void {
    $superAdmin = createSuperAdmin();

    $term = AcademicTerm::query()->firstOrCreate([
        'academic_year_start' => 2026,
        'academic_year_end' => 2027,
        'semester' => '1st Semester',
    ], [
        'is_active' => true,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->call('openCreateModal')
        ->assertSet('showUserModal', true)
        ->set('firstName', 'Bad')
        ->set('lastName', 'Data')
        ->set('userCode', 'EMP-INVALID-01')
        ->set('departmentId', '99999')
        ->set('addedAcademicTermId', (string) $term->id)
        ->call('saveUser')
        ->assertHasErrors(['departmentId' => 'exists']);

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->call('openCreateModal')
        ->set('firstName', 'Bad')
        ->set('lastName', 'Data')
        ->set('userCode', 'EMP-INVALID-02')
        ->set('departmentId', '')
        ->set('addedAcademicTermId', '99999')
        ->call('saveUser')
        ->assertHasErrors(['addedAcademicTermId' => 'exists']);
});

test('employee creation passes with null department and academic term', function (): void {
    $superAdmin = createSuperAdmin();

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->call('openCreateModal')
        ->assertSet('showUserModal', true)
        ->set('firstName', 'Null')
        ->set('lastName', 'Fields')
        ->set('userCode', 'EMP-NULL-01')
        ->set('departmentId', '')
        ->set('addedAcademicTermId', '')
        ->call('saveUser')
        ->assertHasNoErrors(['departmentId', 'addedAcademicTermId'])
        ->assertSet('showUserModal', false);

    $created = User::query()->where('user_code', 'EMP-NULL-01')->first();
    expect($created)->not->toBeNull();
    expect($created?->department_id)->toBeNull();
    expect($created?->added_academic_term_id)->toBeNull();
});

test('employee creation passes with no department and default active academic term', function (): void {
    $superAdmin = createSuperAdmin();

    $term = AcademicTerm::query()->firstOrCreate([
        'academic_year_start' => 2026,
        'academic_year_end' => 2027,
        'semester' => '1st Semester',
    ], [
        'is_active' => true,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->call('openCreateModal')
        ->assertSet('showUserModal', true)
        ->set('firstName', 'Default')
        ->set('lastName', 'Term')
        ->set('userCode', 'EMP-DEFAULT-TERM')
        ->set('departmentId', '')
        ->call('saveUser')
        ->assertHasNoErrors(['departmentId', 'addedAcademicTermId'])
        ->assertSet('showUserModal', false);

    $created = User::query()->where('user_code', 'EMP-DEFAULT-TERM')->first();
    expect($created)->not->toBeNull();
    expect($created?->added_academic_term_id)->toBe($term->id);
});

test('students import handles large csv batches with more than one thousand rows', function (): void {
    $superAdmin = createSuperAdmin();

    Department::query()->create([
        'name' => 'Registrar',
        'code' => 'REG',
    ]);

    $rows = collect(range(1, 1005))
        ->map(fn (int $index): array => [
            sprintf('STU-BATCH-%04d', $index),
            'BATCH, STUDENT'.$index,
            '1ST',
            'Registrar',
            'MLALAF-'.str_repeat('X', 80),
        ])
        ->prepend(['student_number', 'name', 'year_level', 'course_program', 'scholarship_type'])
        ->all();

    $file = createSpreadsheetUpload('students-large.csv', $rows);

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->set('importFile', $file)
        ->call('processImport')
        ->assertSet('toolbarMessage', 'Import finished for students: 1005 created, 0 updated, 0 skipped, 0 failed.');

    expect(User::query()->role('student')->count())->toBe(1005);
});
