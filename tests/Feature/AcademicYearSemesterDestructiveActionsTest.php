<?php

use App\Livewire\AcademicYearSemester;
use App\Models\AcademicTerm;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeAcademicYearSemesterAuditSuperAdmin(): User
{
    $user = User::factory()->create([
        'user_code' => 'AY-AUDIT-'.uniqid(),
        'status' => 'active',
    ]);
    $user->assignRole('superadmin');

    return $user->fresh();
}

function makeAcademicYearSemesterAuditTerm(int $yearStart, bool $active = false): AcademicTerm
{
    return AcademicTerm::query()->create([
        'academic_year_start' => $yearStart,
        'academic_year_end' => $yearStart + 1,
        'semester' => '1st Semester',
        'starts_on' => "{$yearStart}-08-01",
        'ends_on' => "{$yearStart}-12-15",
        'is_active' => $active,
    ]);
}

test('academic year semester single inactive term delete opens and cancels without mutation', function (): void {
    $superAdmin = makeAcademicYearSemesterAuditSuperAdmin();
    $term = makeAcademicYearSemesterAuditTerm(2090);

    Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->call('confirmDeleteTerm', $term->id)
        ->assertSet('showDeleteTermModal', true)
        ->assertSet('pendingDeleteTermId', $term->id)
        ->call('cancelDeleteTerm')
        ->assertSet('showDeleteTermModal', false)
        ->assertSet('pendingDeleteTermId', null);

    $this->assertDatabaseHas('academic_terms', ['id' => $term->id]);
});

test('academic year semester confirmed inactive term delete removes the term', function (): void {
    $superAdmin = makeAcademicYearSemesterAuditSuperAdmin();
    $term = makeAcademicYearSemesterAuditTerm(2091);

    Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->call('confirmDeleteTerm', $term->id)
        ->call('proceedDeleteTerm')
        ->assertSet('showDeleteTermModal', false)
        ->assertSet('pendingDeleteTermId', null);

    $this->assertDatabaseMissing('academic_terms', ['id' => $term->id]);
});

test('academic year semester refuses active term deletion before opening confirmation', function (): void {
    $superAdmin = makeAcademicYearSemesterAuditSuperAdmin();
    $term = makeAcademicYearSemesterAuditTerm(2092, active: true);

    Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->call('confirmDeleteTerm', $term->id)
        ->assertHasErrors(['term' => 'Active academic term cannot be deleted.'])
        ->assertSet('showDeleteTermModal', false)
        ->assertSet('pendingDeleteTermId', null);

    $this->assertDatabaseHas('academic_terms', [
        'id' => $term->id,
        'is_active' => true,
    ]);
});

test('academic year semester bulk delete rechecks active status at execution and preserves active terms', function (): void {
    $superAdmin = makeAcademicYearSemesterAuditSuperAdmin();
    $activeTerm = makeAcademicYearSemesterAuditTerm(2093, active: true);
    $inactiveTerm = makeAcademicYearSemesterAuditTerm(2094);

    $component = Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->set('selectedTermIds', [$inactiveTerm->id])
        ->call('confirmDeleteSelectedTerms')
        ->assertSet('showDeleteSelectedTermsModal', true);

    $inactiveTerm->update(['is_active' => true]);

    $component
        ->call('proceedDeleteSelectedTerms')
        ->assertSet('showDeleteSelectedTermsModal', false)
        ->assertSet('selectedTermIds', [])
        ->assertSet('selectPage', false);

    $this->assertDatabaseHas('academic_terms', ['id' => $activeTerm->id]);
    $this->assertDatabaseHas('academic_terms', [
        'id' => $inactiveTerm->id,
        'is_active' => true,
    ]);
});

test('academic year semester bulk delete removes inactive terms and preserves the active term', function (): void {
    $superAdmin = makeAcademicYearSemesterAuditSuperAdmin();
    $activeTerm = makeAcademicYearSemesterAuditTerm(2097, active: true);
    $inactiveTerm = makeAcademicYearSemesterAuditTerm(2098);

    Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->set('selectedTermIds', [$inactiveTerm->id])
        ->call('confirmDeleteSelectedTerms')
        ->assertSet('showDeleteSelectedTermsModal', true)
        ->call('proceedDeleteSelectedTerms')
        ->assertSet('showDeleteSelectedTermsModal', false)
        ->assertSet('selectedTermIds', [])
        ->assertSet('selectPage', false);

    $this->assertDatabaseHas('academic_terms', [
        'id' => $activeTerm->id,
        'is_active' => true,
    ]);
    $this->assertDatabaseMissing('academic_terms', ['id' => $inactiveTerm->id]);
});

test('academic year semester bulk delete does not delete a term activated during execution', function (): void {
    $superAdmin = makeAcademicYearSemesterAuditSuperAdmin();
    $term = makeAcademicYearSemesterAuditTerm(2096);

    $component = Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->set('selectedTermIds', [$term->id])
        ->call('confirmDeleteSelectedTerms')
        ->assertSet('showDeleteSelectedTermsModal', true);

    $armed = false;
    $promoted = false;

    DB::listen(function (QueryExecuted $query) use (&$armed, &$promoted, $term): void {
        $sql = strtolower($query->sql);
        $bindings = array_map('intval', $query->bindings);

        if (
            ! $armed
            || $promoted
            || ! str_contains($sql, 'select * from')
            || ! str_contains($sql, 'academic_terms')
            || ! str_contains($sql, 'is_active')
            || ! in_array($term->id, $bindings, true)
        ) {
            return;
        }

        $promoted = true;
        AcademicTerm::query()->whereKey($term->id)->update(['is_active' => true]);
    });

    $armed = true;
    try {
        $component
            ->call('proceedDeleteSelectedTerms')
            ->assertSet('showDeleteSelectedTermsModal', false)
            ->assertSet('selectedTermIds', []);
    } finally {
        $armed = false;
    }

    expect($promoted)->toBeTrue();
    $this->assertDatabaseHas('academic_terms', [
        'id' => $term->id,
        'is_active' => true,
    ]);
});

test('academic year semester bulk delete cancellation leaves selected terms intact', function (): void {
    $superAdmin = makeAcademicYearSemesterAuditSuperAdmin();
    $term = makeAcademicYearSemesterAuditTerm(2095);

    Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->set('selectedTermIds', [$term->id])
        ->call('confirmDeleteSelectedTerms')
        ->assertSet('showDeleteSelectedTermsModal', true)
        ->call('cancelDeleteSelectedTerms')
        ->assertSet('showDeleteSelectedTermsModal', false)
        ->assertSet('selectedTermIds', [$term->id]);

    $this->assertDatabaseHas('academic_terms', ['id' => $term->id]);
});

test('academic year semester bulk delete with no selection reports an error without opening', function (): void {
    $superAdmin = makeAcademicYearSemesterAuditSuperAdmin();

    Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->call('confirmDeleteSelectedTerms')
        ->assertHasErrors(['term' => 'Select at least one inactive academic term.'])
        ->assertSet('showDeleteSelectedTermsModal', false)
        ->assertSet('selectedTermIds', []);
});
