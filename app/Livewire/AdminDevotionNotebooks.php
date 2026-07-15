<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\AcademicTerm;
use App\Models\DevotionNotebook;
use App\Models\User;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Title('Devotion Notebook Review')]
class AdminDevotionNotebooks extends Component
{
    use EnsuresSuperAdminAccess;
    use WithPagination;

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
        $termId = $this->resolveTermId();

        $students = User::query()
            ->whereHas('roles', fn (Builder $q): Builder => $q->where('name', 'student'))
            ->with([
                'department:id,name',
                'devotionNotebooks' => fn (Builder $q): Builder => $q->where('academic_term_id', $termId),
            ])
            ->when(
                auth()->user()->hasRole('cell_group_leader'),
                fn (Builder $q): Builder => $q->where('managed_by', auth()->id()),
            )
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
            ->simplePaginate($this->perPage);

        $currentTerm = AcademicTerm::find($termId);

        return view('livewire.admin-devotion-notebooks', [
            'students' => $students,
            'currentTerm' => $currentTerm,
        ]);
    }

    public function openReviewModal(int $userId): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        $user = User::query()->findOrFail($userId);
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

        $notebook = DevotionNotebook::query()->findOrFail($notebookId);
        $notebook->update([
            'status' => 'approved',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ]);

        $this->resetReviewAction();
        $this->refreshModalData();
    }

    public function rejectMonth(int $notebookId): void
    {
        $this->ensurePermissionAccess('devotion.notebooks.review');

        if (trim($this->rejectionReason) === '') {
            throw ValidationException::withMessages([
                'rejectionReason' => 'A rejection reason is required.',
            ]);
        }

        $notebook = DevotionNotebook::query()->findOrFail($notebookId);
        $notebook->update([
            'status' => 'rejected',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => trim($this->rejectionReason),
        ]);

        $this->resetReviewAction();
        $this->refreshModalData();
    }

    public function prepareRejection(int $notebookId, int $month): void
    {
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

        $user = User::query()->findOrFail($this->reviewingUserId);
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

    private function resolveTermId(): int
    {
        if ($this->termFilter !== 'current') {
            return (int) $this->termFilter;
        }

        return AcademicTerm::activeId()
            ?? throw new RuntimeException('No active academic term found.');
    }
}
