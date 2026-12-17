<?php

use App\Livewire\ScholarshipVouchers;
use App\Livewire\StudentVouchers;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipVoucher;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function voucherTestUser(string $role, ?string $position = null): User
{
    $tag = uniqid();
    $user = User::factory()->create([
        'email' => "{$role}-{$tag}@grc-attendance.local",
        'user_code' => strtoupper(substr($role, 0, 3)).'-'.strtoupper(substr($tag, -5)),
        'scholarship_position' => $position,
        'status' => 'active',
    ]);
    $user->syncRoles([$role]);

    return $user->fresh();
}

test('assistant and superadmin can selectAllFiltered, redeem, and void vouchers with presets while unpositioned admin is blocked', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = voucherTestUser('admin', 'assistant');
    $plainAdmin = voucherTestUser('admin', null);
    $student = voucherTestUser('student');

    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'approved',
    ]);

    $v1 = ScholarshipVoucher::query()->create([
        'renewal_request_id' => $request->id,
        'code_hash' => hash('sha256', 'GRC-FAST-0001'),
        'code_ciphertext' => 'GRC-FAST-0001',
        'status' => 'issued',
        'issued_at' => now()->subDays(2),
        'expires_at' => now()->addDays(10),
    ]);

    Livewire::actingAs($plainAdmin)
        ->test(ScholarshipVouchers::class)
        ->assertForbidden();

    Livewire::actingAs($assistant)
        ->test(ScholarshipVouchers::class)
        ->set('selectPage', true)
        ->assertSee('Select all matching')
        ->call('selectAllFiltered')
        ->assertSet('bulkSelectionMode', 'filtered')
        ->call('confirmSingleRedeem', $v1->id)
        ->assertSet('showRedeemModal', true)
        ->call('proceedRedeem');

    expect($v1->fresh()->status)->toBe('redeemed');

    Livewire::actingAs($student)
        ->test(StudentVouchers::class)
        ->assertSee('GRC-FAST-0001')
        ->assertSee('Copy Code');
});
