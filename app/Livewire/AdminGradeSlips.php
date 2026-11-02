<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\GradeSlipSubmission;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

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
            ])
            ->forTerm($termId)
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
        ]);
    }

    public function openReviewModal(int $submissionId): void
    {
        $this->ensurePermissionAccess('grade.slips.verify');

        $submission = GradeSlipSubmission::query()
            ->with(['user', 'academicTerm'])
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

        $submission = $this->pendingSubmission();

        $submission->update([
            'status' => 'verified',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'notes' => $validated['notes'] !== '' ? $validated['notes'] : null,
        ]);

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

        $submission = $this->pendingSubmission();

        $submission->update([
            'status' => 'rejected',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'notes' => $validated['notes'],
        ]);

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

    private function resolveTermId(): int
    {
        if ($this->termFilter !== 'current') {
            return (int) $this->termFilter;
        }

        return AcademicTerm::activeId()
            ?? throw new RuntimeException('No active academic term found.');
    }
}
