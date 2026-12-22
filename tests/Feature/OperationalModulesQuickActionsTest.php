<?php

use App\Livewire\Departments;
use App\Livewire\FellowshipCaregroup;
use App\Livewire\ScholarshipVouchers;
use App\Models\AcademicTerm;
use App\Models\Caregroup;
use App\Models\Department;
use App\Models\FellowshipSchedule;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipVoucher;
use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use App\Services\ScholarshipVoucherService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function quickActionSuperadmin(): User
{
    $user = User::factory()->create([
        'name' => 'Quick Action Superadmin',
        'first_name' => 'Quick',
        'last_name' => 'Superadmin',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    assignTestPrimaryRole($user, 'superadmin');

    return $user->fresh();
}

test('scholarship vouchers keeps all row actions inside action dropdown', function (): void {
    $admin = quickActionSuperadmin();
    $student = User::factory()->create(['name' => 'Voucher Scholar']);
    $termId = AcademicTerm::activeId();
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $termId,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    $renewalRequest = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'renewal_window_id' => $window->id,
        'status' => 'approved',
    ]);

    $voucher = ScholarshipVoucher::factory()->create([
        'renewal_request_id' => $renewalRequest->id,
        'status' => 'issued',
    ]);
    app(ScholarshipVoucherService::class)->backfillLegacyIssues();

    $component = Livewire::actingAs($admin)->test(ScholarshipVouchers::class);
    $html = $component->html();
    $actionsPos = strpos($html, 'data-col="actions"');
    expect($actionsPos)->not->toBeFalse();

    $actionsCell = substr($html, $actionsPos);
    [$beforeMenu, $afterMenuStart] = explode('data-flux-menu', $actionsCell, 2) + ['', ''];

    expect($beforeMenu)
        ->toContain('Actions')
        ->not->toContain('Copy')
        ->not->toContain('Copy Code')
        ->not->toContain('Open Renewal Queue')
        ->not->toContain('navigator.clipboard');

    expect($afterMenuStart)
        ->toContain('data-flux-menu-item')
        ->toContain('Open Renewal Queue')
        ->not->toContain('Copy Code')
        ->toContain(route('admin.queues.renewal-approvals'));

    expect(ScholarshipVoucherIssue::query()->where('legacy_voucher_id', $voucher->id)->exists())->toBeTrue()
        ->and($html)->not->toContain($voucher->code);
});

test('departments keeps all row actions inside action dropdown', function (): void {
    $admin = quickActionSuperadmin();

    $department = Department::query()->create([
        'name' => 'Student Affairs',
        'code' => 'OSA',
        'description' => 'Office of Student Affairs',
    ]);

    $component = Livewire::actingAs($admin)->test(Departments::class);
    $html = $component->html();
    $actionsPos = strpos($html, 'data-col="actions"');
    expect($actionsPos)->not->toBeFalse();

    $actionsCell = substr($html, $actionsPos);
    [$beforeMenu, $afterMenuStart] = explode('data-flux-menu', $actionsCell, 2) + ['', ''];

    expect($beforeMenu)
        ->toContain('Actions')
        ->not->toContain('Terminal Access')
        ->not->toContain(route('attendance-terminals', ['department' => $department->id]))
        ->not->toContain('Edit')
        ->not->toContain('Delete')
        ->not->toContain("openEditModal({$department->id})")
        ->not->toContain("confirmDeleteDepartment({$department->id})");

    expect($afterMenuStart)
        ->toContain('data-flux-menu-item')
        ->toContain('Manage Terminal Access')
        ->toContain(route('attendance-terminals', ['department' => $department->id]))
        ->toContain('Edit')
        ->toContain("openEditModal({$department->id})")
        ->toContain('Delete')
        ->toContain("confirmDeleteDepartment({$department->id})");
});

test('fellowship caregroup keeps manage people outside and edit/delete inside action dropdown', function (): void {
    $admin = quickActionSuperadmin();

    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'title' => 'Friday Fellowship',
        'scheduled_date' => now()->addDay()->toDateString(),
        'start_time' => now()->addDay()->setTime(9, 0),
        'end_time' => now()->addDay()->setTime(11, 0),
        'location' => 'Chapel',
    ]);

    $caregroup = Caregroup::query()->create([
        'fellowship_schedule_id' => $schedule->id,
        'name' => 'Faith Cell',
    ]);

    $component = Livewire::actingAs($admin)
        ->test(FellowshipCaregroup::class)
        ->call('openDetailsPanel', $schedule->id);

    $html = $component->html();
    [$beforeMenu, $afterMenuStart] = explode('data-flux-menu', $html, 2) + ['', ''];

    expect($beforeMenu)
        ->toContain('Manage people')
        ->toContain("openPeopleModal({$caregroup->id})")
        ->toContain('Caregroup actions')
        ->not->toContain("openEditCaregroup({$caregroup->id})")
        ->not->toContain("deleteCaregroup({$caregroup->id})");

    expect($afterMenuStart)
        ->toContain('data-flux-menu-item')
        ->toContain('Edit name')
        ->toContain("openEditCaregroup({$caregroup->id})")
        ->toContain('Delete')
        ->toContain("deleteCaregroup({$caregroup->id})")
        ->toContain('wire:confirm');
});
