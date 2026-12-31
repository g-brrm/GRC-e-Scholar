<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\DevotionNotebook;
use App\Models\User;
use App\Services\SecurityAuditService;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Devotion Notebook Records')]
class AdminDevotionNotebooks extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;
    use WithPagination;

    /**
     * @return array<int, string>
     */
    protected function filterDropdownProperties(): array
    {
        return ['statusFilter'];
    }

    public string $search = '';

    public string $statusFilter = 'all';

    public string $termFilter = 'current';

    public int $perPage = 15;

    public bool $showReviewModal = false;

    public ?int $reviewingUserId = null;

    public ?int $reviewingMonth = null;

    public ?int $reviewingNotebookId = null;

    public string $action = '';

    public string $rejectionReason = '';

    /** @var array<int, array{month: int, status: string, submission: mixed, rejection_reason: string|null}> */
    public array $studentMonths = [];

    public function mount(): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');
        $termId = $this->resolveTermId();

        $students = $this->studentQuery()
            ->with([
                'department:id,name',
                'devotionNotebooks' => fn (Relation $q): Relation => $termId !== null
                    ? $q->where('academic_term_id', $termId)
                    : $q->whereRaw('1 = 0'),
            ])
            ->when(
                $this->search !== '',
                fn (Builder $q): Builder => $q->where(function (Builder $inner): void {
                    $inner
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%');
                }),
            )
            ->when(
                $this->statusFilter !== 'all',
                function (Builder $q) use ($termId): void {
                    if ($this->statusFilter === 'pending') {
                        $q->whereHas('devotionNotebooks', fn (Builder $sq): Builder => $sq
                            ->where('academic_term_id', $termId)
                            ->where('status', 'pending'),
                        );
                    } elseif ($this->statusFilter === 'rejected') {
                        $q->whereHas('devotionNotebooks', fn (Builder $sq): Builder => $sq
                            ->where('academic_term_id', $termId)
                            ->where('status', 'rejected'),
                        );
                    } elseif ($this->statusFilter === 'approved') {
                        $q->whereDoesntHave('devotionNotebooks', fn (Builder $sq): Builder => $sq
                            ->where('academic_term_id', $termId)
                            ->where('status', '!=', 'approved'),
                        )->whereHas('devotionNotebooks', fn (Builder $sq): Builder => $sq
                            ->where('academic_term_id', $termId),
                        );
                    }
                },
            )
            ->orderBy('name')
            ->paginate($this->perPage);

        $currentTerm = AcademicTerm::find($termId);
        $requiredDevotionMonths = app(StudentComplianceService::class)->devotionRequiredMonths();

        return view('livewire.admin-devotion-notebooks', [
            'students' => $students,
            'currentTerm' => $currentTerm,
            'requiredDevotionMonths' => $requiredDevotionMonths,
        ]);
    }

    public function reviewStudentNotebooks(int $userId): void
    {
        $this->openReviewModal($userId);
    }

    public function openReviewModal(int $userId): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $user = $this->studentQuery()->findOrFail($userId);
        $termId = $this->resolveTermId();

        $this->studentMonths = app(StudentComplianceService::class)
            ->devotionMonthlyStatus($user, $termId);

        $this->reviewingUserId = $userId;
        $this->showReviewModal = true;

        $this->resetReviewAction();
    }

    public function closeReviewModal(): void
    {
        $this->showReviewModal = false;
        $this->reviewingUserId = null;
        $this->reviewingMonth = null;
        $this->reviewingNotebookId = null;
        $this->studentMonths = [];
        $this->resetReviewAction();
    }

    public function approveMonth(int $notebookId): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $notebook = DB::transaction(function () use ($notebookId): DevotionNotebook {
            $notebook = $this->finalizePendingNotebook($notebookId, [
                'status' => 'approved',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'devotion_notebook_approved',
                auth()->user(),
                $notebook,
            );

            return $notebook;
        });

        app(\App\Services\ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
            (int) $notebook->user_id,
            (int) $notebook->academic_term_id,
        );

        $this->resetReviewAction();
        $this->refreshModalData();
    }

    public function rejectMonth(int $notebookId): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $this->rejectionReason = trim($this->rejectionReason);
        $validated = $this->validate([
            'rejectionReason' => ['required', 'string', 'max:1000'],
        ], [
            'rejectionReason.required' => 'A rejection reason is required.',
        ]);

        $notebook = DB::transaction(function () use ($notebookId, $validated): DevotionNotebook {
            $notebook = $this->finalizePendingNotebook($notebookId, [
                'status' => 'rejected',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => $validated['rejectionReason'],
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'devotion_notebook_rejected',
                auth()->user(),
                $notebook,
                ['reason' => $validated['rejectionReason']],
            );

            return $notebook;
        });

        $this->resetReviewAction();
        $this->refreshModalData();
    }

    public function prepareRejection(int $notebookId, int $month): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');
        $this->notebookQuery()
            ->where('status', 'pending')
            ->findOrFail($notebookId);

        $this->action = 'reject';
        $this->reviewingNotebookId = $notebookId;
        $this->reviewingMonth = $month;
        $this->rejectionReason = '';
    }

    public function cancelRejection(): void
    {
        $this->resetReviewAction();
    }

    private function refreshModalData(): void
    {
        if ($this->reviewingUserId === null) {
            return;
        }

        $user = $this->studentQuery()->findOrFail($this->reviewingUserId);
        $termId = $this->resolveTermId();

        $this->studentMonths = app(StudentComplianceService::class)
            ->devotionMonthlyStatus($user, $termId);
    }

    private function resetReviewAction(): void
    {
        $this->action = '';
        $this->reviewingNotebookId = null;
        $this->reviewingMonth = null;
        $this->rejectionReason = '';
    }

    private function resolveTermId(): ?int
    {
        if ($this->termFilter !== 'current') {
            return is_numeric($this->termFilter) ? (int) $this->termFilter : null;
        }

        return AcademicTerm::activeId();
    }

    private function studentQuery(): Builder
    {
        $query = User::query()
            ->visibleTo(auth()->user())
            ->whereHas('roles', fn (Builder $q): Builder => $q->where('name', 'student'));

        if (auth()->user()?->hasRole('cell_group_leader')) {
            $query->where('managed_by', auth()->id());
        }

        return $query;
    }

    private function notebookQuery(): Builder
    {
        $termId = $this->resolveTermId();

        return DevotionNotebook::query()
            ->whereIn('user_id', $this->studentQuery()->select('id'))
            ->when(
                $termId !== null,
                fn (Builder $q): Builder => $q->where('academic_term_id', $termId),
                fn (Builder $q): Builder => $q->whereRaw('1 = 0'),
            );
    }

    /**
     * Finalize a devotion notebook only while it is still pending.
     *
     * @param  array<string, mixed>  $data
     */
    private function finalizePendingNotebook(int $notebookId, array $data): DevotionNotebook
    {
        $notebook = $this->notebookQuery()
            ->where('status', 'pending')
            ->findOrFail($notebookId);
        $updated = $this->notebookQuery()
            ->whereKey($notebook->id)
            ->where('status', 'pending')
            ->update($data);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'reviewingNotebookId' => 'This devotion notebook has already been finalized.',
            ]);
        }

        return $notebook->fill($data);
    }
}
