<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\GradeSlipSubmission;
use App\Services\ScholarshipAutomationService;
use App\Services\SecurityAuditService;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Grade Slip Records')]
class AdminGradeSlips extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $termFilter = 'current';

    public int $perPage = 15;

    public bool $showReviewModal = false;

    public ?int $reviewingSubmissionId = null;

    public ?GradeSlipSubmission $reviewingSubmission = null;

    public string $notes = '';

    public function mount(): void
    {
        $this->ensurePermissionAccess('grade.slips.verify');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    protected function filterDropdownProperties(): array
    {
        return ['statusFilter'];
    }

    public function render(): View
    {
        $termId = $this->resolveTermId();

        $submissions = GradeSlipSubmission::query()
            ->with([
                'user:id,name,user_code,department_id',
                'user.department:id,name',
                'academicTerm:id,academic_year_start,academic_year_end,semester',
                'studentDocument',
            ])
            ->when(
                $termId !== null,
                fn (Builder $query): Builder => $query->where('academic_term_id', $termId),
                fn (Builder $query): Builder => $query->whereKey(0),
            )
            ->when(
                $this->search !== '',
                fn (Builder $query): Builder => $query->whereHas(
                    'user',
                    fn (Builder $inner): Builder => $inner
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%'),
                ),
            )
            ->when(
                $this->statusFilter !== 'all',
                fn (Builder $query): Builder => $query->where('status', $this->statusFilter),
            )
            ->orderByDesc('submission_date')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        $currentTerm = AcademicTerm::find($termId);

        return view('livewire.admin-grade-slips', [
            'submissions' => $submissions,
            'currentTerm' => $currentTerm,
            'maximumGwa' => app(StudentComplianceService::class)->maximumGwa(),
        ]);
    }

    public function openReviewModal(int $submissionId): void
    {
        $this->ensurePermissionAccess('grade.slips.verify');

        $submission = GradeSlipSubmission::query()
            ->with(['user', 'academicTerm', 'studentDocument'])
            ->findOrFail($submissionId);

        $this->reviewingSubmission = $submission;
        $this->reviewingSubmissionId = $submission->id;
        $this->notes = $submission->notes ?? '';
        $this->showReviewModal = true;
    }

    public function closeReviewModal(): void
    {
        $this->showReviewModal = false;
        $this->reviewingSubmissionId = null;
        $this->reviewingSubmission = null;
        $this->notes = '';
        $this->resetValidation();
    }

    public function verifySubmission(): void
    {
        $this->ensurePermissionAccess('grade.slips.verify');

        $this->notes = trim($this->notes);
        $validated = $this->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $submission = DB::transaction(function () use ($validated): GradeSlipSubmission {
            $submission = $this->finalizePendingSubmission([
                'status' => 'verified',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'notes' => $validated['notes'] !== '' ? $validated['notes'] : null,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'grade_slip_verified',
                auth()->user(),
                $submission,
                ['notes' => $validated['notes'] !== '' ? $validated['notes'] : null],
            );

            return $submission;
        });

        app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
            (int) $submission->user_id,
            (int) $submission->academic_term_id,
        );

        $this->closeReviewModal();
        $this->dispatch('toast', message: 'Grade slip verified successfully.', type: 'success');
    }

    public function rejectSubmission(): void
    {
        $this->ensurePermissionAccess('grade.slips.verify');

        $this->notes = trim($this->notes);
        $validated = $this->validate([
            'notes' => ['required', 'string', 'max:1000'],
        ], [
            'notes.required' => 'A rejection reason is required.',
        ]);

        $submission = DB::transaction(function () use ($validated): GradeSlipSubmission {
            $submission = $this->finalizePendingSubmission([
                'status' => 'rejected',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'notes' => $validated['notes'],
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'grade_slip_rejected',
                auth()->user(),
                $submission,
                ['reason' => $validated['notes']],
            );

            return $submission;
        });

        $this->closeReviewModal();
        $this->dispatch('toast', message: 'Grade slip rejected.', type: 'warning');
    }

    private function pendingSubmission(): GradeSlipSubmission
    {
        if ($this->reviewingSubmissionId === null) {
            throw ValidationException::withMessages([
                'reviewingSubmissionId' => 'Select a pending grade slip before taking action.',
            ]);
        }

        return GradeSlipSubmission::query()
            ->where('status', 'pending')
            ->findOrFail($this->reviewingSubmissionId);
    }

    /**
     * Finalize a grade slip only while it is still pending.
     *
     * @param  array<string, mixed>  $data
     */
    private function finalizePendingSubmission(array $data): GradeSlipSubmission
    {
        $submission = $this->pendingSubmission();
        $updated = GradeSlipSubmission::query()
            ->whereKey($submission->id)
            ->where('status', 'pending')
            ->update($data);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'reviewingSubmissionId' => 'This grade slip has already been finalized.',
            ]);
        }

        return $submission->fill($data);
    }

    private function resolveTermId(): ?int
    {
        if ($this->termFilter !== 'current') {
            return (int) $this->termFilter;
        }

        return AcademicTerm::activeId();
    }
}
