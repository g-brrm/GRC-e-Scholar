<?php

use App\Livewire\Students;
use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\User;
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

function createSuperAdmin(): User
{
    $user = User::factory()->create([
        'first_name' => 'Super',
        'last_name' => 'Admin',
        'name' => 'Super Admin',
        'user_code' => 'SAD-0001',
        'status' => 'active',
    ]);

    $user->assignRole('superadmin');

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
        ->assertSee('Download Template')
        ->assertSee('CSV Fallback')
        ->assertSee('Download Guide')
        ->assertSee('QR Code');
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

test('superadmin can open and download qr code for managed user', function () {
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
        ['first_name', 'middle_name', 'last_name', 'email', 'user_code', 'department', 'status', 'password'],
        ['Juan', 'Dela', 'Cruz', 'juan.cruz@school.local', 'STU-0901', 'IT Department', 'active', ''],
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
        ['first_name', 'middle_name', 'last_name', 'email', 'user_code', 'department', 'status', 'password'],
        ['Juan', '', '', 'invalid-email', 'STU-FAIL-01', 'Unknown Department', 'pending', '123'],
        ['Maria', '', 'Santos', 'maria@school.local', 'STU-FAIL-01', 'IT Department', 'active', ''],
    ]);

    $component = Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->set('importFile', $file)
        ->call('processImport')
        ->assertSet('showImportModal', false);

    expect($component->get('toolbarMessage'))->toContain('0 created, 0 updated, 0 skipped, 2 failed');
    expect($component->get('importErrors'))->toContain(
        'Row 2, column last_name: The last_name column is required.',
        'Row 2, column email: The email column must contain a valid email address.',
        'Row 2, column department: Department not found. Match the department name exactly.',
        'Row 2, column status: The status column must be active or inactive.',
        'Row 2, column password: The password column must be at least 8 characters.',
        'Row 3, column user_code: Duplicate user_code detected in the uploaded file.',
    );
});

test('students import rejects spreadsheets with broken headers or no data rows', function (): void {
    $superAdmin = createSuperAdmin();

    $brokenHeaderFile = createSpreadsheetUpload('students-broken-header.xlsx', [
        ['first_name', 'middle_name', 'email'],
        ['Juan', 'Dela', 'juan@school.local'],
    ]);

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->set('importFile', $brokenHeaderFile)
        ->call('processImport')
        ->assertHasErrors(['importFile']);

    $emptyDataFile = createSpreadsheetUpload('students-empty.xlsx', [
        ['first_name', 'middle_name', 'last_name', 'email', 'user_code', 'department', 'status', 'password'],
    ]);

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->set('importFile', $emptyDataFile)
        ->call('processImport')
        ->assertHasErrors(['importFile']);
});

test('students import handles large csv batches with more than one thousand rows', function (): void {
    $superAdmin = createSuperAdmin();

    Department::query()->create([
        'name' => 'Registrar',
        'code' => 'REG',
    ]);

    $rows = collect(range(1, 1005))
        ->map(fn (int $index): array => [
            'Student'.$index,
            '',
            'Batch',
            'batch'.$index.'@school.local',
            sprintf('STU-BATCH-%04d', $index),
            'Registrar',
            'active',
            '',
        ])
        ->prepend(['first_name', 'middle_name', 'last_name', 'email', 'user_code', 'department', 'status', 'password'])
        ->all();

    $file = createSpreadsheetUpload('students-large.csv', $rows);

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->set('importFile', $file)
        ->call('processImport')
        ->assertSet('toolbarMessage', 'Import finished for students: 1005 created, 0 updated, 0 skipped, 0 failed.');

    expect(User::query()->role('student')->count())->toBe(1005);
});
