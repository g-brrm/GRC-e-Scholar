<?php

use App\Livewire\Students;
use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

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
        ->assertSee('Download Guide')
        ->assertSee('QR Code');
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

test('students import and latest import status buttons are functional', function () {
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

    $csvContent = <<<'CSV'
first_name,middle_name,last_name,email,user_code,department,status,password
Juan,Dela,Cruz,juan.cruz@school.local,STU-0901,IT Department,active,
CSV;

    $file = UploadedFile::fake()->createWithContent('students.csv', $csvContent);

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
