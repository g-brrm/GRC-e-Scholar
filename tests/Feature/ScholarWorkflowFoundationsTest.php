<?php

use App\Livewire\Concerns\HasBulkSelection;
use App\Models\AcademicTerm;
use App\Models\DevotionNotebook;
use App\Models\GradeSlipSubmission;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeRoleUser(string $role, ?string $position = null, ?string $suffix = null): User
{
    $tag = $suffix ?? uniqid();
    $user = User::factory()->create([
        'email' => "{$role}-{$tag}@grc-attendance.local",
        'user_code' => strtoupper(substr($role, 0, 3)).'-'.strtoupper(substr($tag, -5)),
        'scholarship_position' => $position,
        'status' => 'active',
    ]);
    $user->syncRoles([$role]);

    return $user->fresh();
}

test('superadmin and positioned admins can approve renewals, manage vouchers, and override while unpositioned admin and other roles keep existing limits', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $superadmin = makeRoleUser('superadmin');
    $head = makeRoleUser('admin', 'scholar_head');
    $assistant = makeRoleUser('admin', 'assistant');
    $unpositionedAdmin = makeRoleUser('admin', null);
    $pastor = makeRoleUser('pastor');
    $student = makeRoleUser('student');

    expect($superadmin->canFinalizeRenewal())->toBeTrue()
        ->and($superadmin->canManageVoucherLifecycle())->toBeTrue()
        ->and($superadmin->hasEffectivePermission('vouchers.manage'))->toBeTrue()
        ->and($superadmin->canOverrideScholarshipDecisions())->toBeTrue()
        ->and($head->canFinalizeRenewal())->toBeTrue()
        ->and($head->canManageVoucherLifecycle())->toBeTrue()
        ->and($head->hasEffectivePermission('vouchers.manage'))->toBeTrue()
        ->and($head->canOverrideScholarshipDecisions())->toBeTrue()
        ->and($assistant->canFinalizeRenewal())->toBeFalse()
        ->and($assistant->canManageVoucherLifecycle())->toBeFalse()
        ->and($assistant->hasEffectivePermission('vouchers.manage'))->toBeTrue()
        ->and($assistant->canOverrideScholarshipDecisions())->toBeTrue();

    foreach ([$unpositionedAdmin, $pastor, $student] as $restricted) {
        expect($restricted->hasEffectivePermission('renewal.requests.approve'))->toBeFalse()
            ->and($restricted->hasEffectivePermission('vouchers.manage'))->toBeFalse()
            ->and($restricted->canOverrideScholarshipDecisions())->toBeFalse();
    }
});

test('HasBulkSelection handles page selection, select all filtered, chunking by 25, and approve-all-ready modal state', function (): void {
    $harness = new class
    {
        use HasBulkSelection;

        public function runApplySelectPage(bool $selected, array $ids): void
        {
            $this->applySelectPageForIds($selected, $ids);
        }

        public function runSyncSelectPage(array $ids): void
        {
            $this->syncSelectPageForIds($ids);
        }

        public function runSelectAllFiltered(int $total): void
        {
            $this->activateSelectAllFiltered($total);
        }

        public function runOpenReadyModal(int $count): void
        {
            $this->openApproveAllReadyModal($count);
        }

        public function runChunk(array $ids): array
        {
            return $this->takeNextBulkChunk($ids);
        }

        public function runResetAfterFilter(): void
        {
            $this->resetBulkSelectionAfterFilterChange();
        }
    };

    $harness->runApplySelectPage(true, [1, 2, 3, 2, 0]);
    expect($harness->selectedItemIds)->toBe([1, 2, 3])
        ->and($harness->bulkSelectedCount())->toBe(3);

    $harness->runSyncSelectPage([1, 2, 3]);
    expect($harness->selectPage)->toBeTrue();

    $harness->selectedItemIds = [1, 2];
    $harness->runSyncSelectPage([1, 2, 3]);
    expect($harness->selectPage)->toBeFalse();

    $harness->runSelectAllFiltered(60);
    expect($harness->bulkSelectionMode)->toBe('filtered')
        ->and($harness->bulkSelectedCount())->toBe(60)
        ->and($harness->selectedItemIds)->toBe([]);

    $chunk = $harness->runChunk(range(1, 30));
    expect($chunk['batch'])->toHaveCount(25)
        ->and($chunk['remaining'])->toHaveCount(5);

    $harness->runOpenReadyModal(12);
    expect($harness->showApproveAllReadyModal)->toBeTrue()
        ->and($harness->approveAllReadyCount)->toBe(12);

    $harness->cancelApproveAllReady();
    expect($harness->showApproveAllReadyModal)->toBeFalse()
        ->and($harness->approveAllReadyCount)->toBe(0);

    $harness->runResetAfterFilter();
    expect($harness->bulkSelectionMode)->toBe('manual')
        ->and($harness->bulkSelectedCount())->toBe(0);
});

test('scholarship:audit-documents reports unresolvable renewal, grade slip, and devotion files without mutating records', function (): void {
    Storage::fake('local');
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $student = makeRoleUser('student');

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
        'status' => 'submitted',
    ]);

    Storage::disk('local')->put('renewal-documents/ok.pdf', '%PDF-1.4 ok');
    Storage::disk('local')->put('grade-slips/ok.pdf', '%PDF-1.4 ok');
    Storage::disk('local')->put('devotion/ok.pdf', '%PDF-1.4 ok');

    $validRenewalDoc = RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'old_cor',
        'original_name' => 'ok.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 11,
        'checksum' => hash('sha256', '%PDF-1.4 ok'),
        'provider' => 'filesystem',
        'provider_key' => 'renewal-documents/ok.pdf',
        'status' => 'pending',
        'submitted_by' => $student->id,
    ]);

    $missingRenewalDoc = RenewalDocument::query()->create([
        'renewal_request_id' => $request->id,
        'type' => 'gradeslip',
        'original_name' => 'missing.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 11,
        'checksum' => hash('sha256', 'missing'),
        'provider' => 'filesystem',
        'provider_key' => 'renewal-documents/does-not-exist.pdf',
        'status' => 'pending',
        'submitted_by' => $student->id,
    ]);

    // Insert a corrupted (unencrypted) provider_key row to simulate APP_KEY mismatch.
    $corruptedId = DB::table('renewal_documents')->insertGetId([
        'renewal_request_id' => $request->id,
        'type' => 'id_photo',
        'original_name' => 'corrupted.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 11,
        'checksum' => hash('sha256', 'corrupted'),
        'provider' => 'filesystem',
        'provider_key' => 'not-valid-encrypted-payload',
        'status' => 'pending',
        'submitted_by' => $student->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/missing.pdf',
        'status' => 'pending',
        'gwa' => 1.50,
    ]);

    DevotionNotebook::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'file_path' => 'devotion/missing.pdf',
        'status' => 'pending',
    ]);

    $exitCode = Artisan::call('scholarship:audit-documents', ['--json' => true]);
    $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

    expect($exitCode)->toBe(1)
        ->and($payload['checked'])->toBe(['renewal' => 3, 'grade_slip' => 1, 'devotion' => 1])
        ->and($payload['unresolvable_count'])->toBe(4);

    $reasonsById = collect($payload['unresolvable'])->keyBy(fn (array $row): string => $row['model'].':'.$row['id']);

    expect($reasonsById->has("renewal_document:{$validRenewalDoc->id}"))->toBeFalse()
        ->and($reasonsById->get("renewal_document:{$missingRenewalDoc->id}")['reason'])->toContain('file_missing')
        ->and($reasonsById->get("renewal_document:{$corruptedId}")['reason'])->toContain('provider_key_decrypt_failed')
        ->and(RenewalDocument::query()->count())->toBe(3);
});
