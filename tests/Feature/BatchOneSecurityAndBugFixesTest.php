<?php

use App\Livewire\AttendanceReviewTable;
use App\Livewire\Permissions;
use App\Livewire\Roles;
use App\Livewire\ScholarshipVouchers;
use App\Livewire\UserAccess;
use App\Models\AcademicTerm;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipVoucher;
use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('attendance review reject sets attended to false', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $student = User::factory()->create(['status' => 'active']);
    $student->syncRoles(['student']);

    $term = AcademicTerm::active() ?? AcademicTerm::query()->firstOrFail();

    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Friday Fellowship',
        'scheduled_date' => now()->toDateString(),
        'start_time' => '17:00',
        'end_time' => '19:00',
    ]);

    $attendance = FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'academic_term_id' => $term->id,
        'attended' => true,
    ]);

    Livewire::actingAs($superadmin)
        ->test(AttendanceReviewTable::class)
        ->call('reject', 'fellowship', $attendance->id);

    $attendance->refresh();
    expect($attendance->attended)->toBeFalse()
        ->and($attendance->verified_at)->not->toBeNull();
});

test('scholarship head and superadmin can redeem vouchers without type errors', function (): void {
    $term = AcademicTerm::active() ?? AcademicTerm::query()->firstOrFail();

    $head = User::factory()->create([
        'status' => 'active',
        'scholarship_position' => 'scholar_head',
    ]);
    $head->syncRoles(['admin']);

    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $student = User::factory()->create(['status' => 'active']);
    $student->syncRoles(['student']);

    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'name' => 'Renewal Window Test',
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addWeek(),
        'is_active' => true,
    ]);

    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'approved',
        'submitted_at' => now(),
    ]);

    $code = 'GRC-TEST-9999';
    $voucher = ScholarshipVoucher::query()->create([
        'renewal_request_id' => $request->id,
        'code_ciphertext' => $code,
        'code_hash' => hash('sha256', strtoupper($code)),
        'status' => 'issued',
        'issued_at' => now(),
    ]);
    $issue = ScholarshipVoucherIssue::query()->create([
        'renewal_request_id' => $request->id,
        'legacy_voucher_id' => $voucher->id,
        'issue_number' => 1,
        'code_ciphertext' => $code,
        'code_hash' => hash('sha256', strtoupper($code)),
        'code_reference' => substr((string) preg_replace('/[^A-Z0-9]/', '', strtoupper($code)), -8),
        'status' => 'issued',
        'issued_at' => now(),
    ]);
    $reference = $issue->code_reference;

    Livewire::actingAs($superadmin)
        ->test(ScholarshipVouchers::class)
        ->set('selectedVoucherIds', [$issue->id])
        ->call('confirmBulkRedeem')
        ->assertSet('showRedeemModal', true)
        ->call('cancelRedeem');

    Livewire::actingAs($head)
        ->test(ScholarshipVouchers::class)
        ->set('termFilter', 'all')
        ->set('search', $reference)
        ->assertSee($reference)
        ->set('selectedVoucherIds', [$issue->id])
        ->call('confirmBulkRedeem')
        ->call('proceedRedeem');

    expect($issue->fresh()->status)->toBe('redeemed')
        ->and($voucher->fresh()->status)->toBe('redeemed');
});

test('permissions bulk assign enforces head-only invariant', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $studentRole = Role::query()->where('name', 'student')->firstOrFail();
    $voucherPerm = Permission::query()->where('name', 'vouchers.manage')->firstOrFail();

    Livewire::actingAs($superadmin)
        ->test(Permissions::class)
        ->set('search', 'vouchers.manage')
        ->set('selectedPermissionIds', [$voucherPerm->id])
        ->set('bulkTargetRoleId', (string) $studentRole->id)
        ->call('confirmBulkAssignRole')
        ->assertHasErrors(['permissions']);
});

test('roles protect superadmin from edits and core primary roles from deletion', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $superadminRole = Role::query()->where('name', 'superadmin')->firstOrFail();
    $studentRole = Role::query()->where('name', 'student')->firstOrFail();

    Livewire::actingAs($superadmin)
        ->test(Roles::class)
        ->call('openEditModal', $superadminRole->id)
        ->set('name', 'renamed-superadmin')
        ->call('saveRole')
        ->assertHasErrors(['role']);

    Livewire::actingAs($superadmin)
        ->test(Roles::class)
        ->call('deleteRole', $studentRole->id)
        ->assertHasErrors(['role']);
});

test('staff bulk role action ignores student accounts', function (): void {
    $superadmin = User::factory()->create(['status' => 'active']);
    $superadmin->syncRoles(['superadmin']);

    $student = User::factory()->create(['status' => 'active']);
    $student->syncRoles(['student']);

    Livewire::actingAs($superadmin)
        ->test(UserAccess::class)
        ->set('selectedUserIds', [$student->id])
        ->set('bulkRoleName', 'admin')
        ->call('confirmBulkRole');

    expect($student->fresh()->hasRole('student'))->toBeTrue()
        ->and($student->fresh()->hasRole('admin'))->toBeFalse();
});
