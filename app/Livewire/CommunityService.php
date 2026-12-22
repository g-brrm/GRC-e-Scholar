<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Models\AcademicTerm;
use App\Models\CommunityServiceAssignment;
use App\Models\CommunityServiceSession;
use App\Services\CommunityServiceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Community Service')]
class CommunityService extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'active';

    public string $termFilter = 'active';

    public bool $showAssignmentModal = false;

    public bool $showDetailsModal = false;

    public ?int $editingAssignmentId = null;

    public ?int $selectedAssignmentId = null;

    public string $requiredHours = '';

    public string $reason = '';

    public function mount(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTermFilter(): void
    {
        $this->resetPage();
    }

    public function openAssignmentModal(int $assignmentId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $assignment = CommunityServiceAssignment::query()
            ->with('student:id,name,user_code')
            ->findOrFail($assignmentId);

        if ($assignment->status !== CommunityServiceAssignment::STATUS_ACTIVE) {
            $this->addError('assignment', 'Only active Community Service assignments can be edited.');

            return;
        }

        $this->editingAssignmentId = $assignment->id;
        $this->requiredHours = (string) $assignment->required_hours;
        $this->reason = (string) $assignment->reason;
        $this->resetValidation();
        $this->showOnlyModal('showAssignmentModal');
    }

    public function closeAssignmentModal(): void
    {
        $this->showAssignmentModal = false;
        $this->editingAssignmentId = null;
        $this->requiredHours = '';
        $this->reason = '';
        $this->resetValidation();
    }

    public function saveAssignment(CommunityServiceService $communityServiceService): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $validated = $this->validate([
            'requiredHours' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $assignment = CommunityServiceAssignment::query()
            ->with(['student', 'academicTerm'])
            ->findOrFail($this->editingAssignmentId);

        $communityServiceService->assign(
            $assignment->student,
            $assignment->academicTerm,
            (float) $validated['requiredHours'],
            $validated['reason'],
            auth()->user(),
        );

        $this->closeAssignmentModal();
        $this->dispatch('toast', message: 'Community Service assignment updated.', type: 'success');
    }

    public function openDetails(int $assignmentId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');
        CommunityServiceAssignment::query()->findOrFail($assignmentId);
        $this->selectedAssignmentId = $assignmentId;
        $this->showOnlyModal('showDetailsModal');
    }

    public function closeDetails(): void
    {
        $this->showDetailsModal = false;
        $this->selectedAssignmentId = null;
    }

    public function render(): View
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');

        $termId = $this->resolvedTermId();
        $baseQuery = $this->assignmentQuery($termId, includeStatus: false);
        $assignments = $this->assignmentQuery($termId)->paginate(15);

        return view('livewire.community-service', [
            'assignments' => $assignments,
            'selectedAssignment' => $this->selectedAssignment(),
            'academicTerms' => AcademicTerm::query()
                ->orderByDesc('academic_year_start')
                ->orderByDesc('id')
                ->get(),
            'stats' => [
                'total' => (clone $baseQuery)->count(),
                'active' => (clone $baseQuery)->where('status', CommunityServiceAssignment::STATUS_ACTIVE)->count(),
                'completed' => (clone $baseQuery)->where('status', CommunityServiceAssignment::STATUS_COMPLETED)->count(),
            ],
        ]);
    }

    private function resolvedTermId(): ?int
    {
        if ($this->termFilter === 'active') {
            return AcademicTerm::activeId();
        }

        if ($this->termFilter === 'all' || $this->termFilter === '') {
            return null;
        }

        return (int) $this->termFilter;
    }

    private function assignmentQuery(?int $termId, bool $includeStatus = true): Builder
    {
        return CommunityServiceAssignment::query()
            ->with([
                'student:id,name,user_code,department_id',
                'student.department:id,name',
                'academicTerm:id,academic_year_start,academic_year_end,semester',
                'assigner:id,name',
            ])
            ->withSum([
                'sessions as rendered_hours' => fn (Builder $query): Builder => $query->where('status', CommunityServiceSession::STATUS_COMPLETED),
            ], 'rendered_hours')
            ->withCount('sessions')
            ->when($termId !== null, fn (Builder $query): Builder => $query->where('academic_term_id', $termId))
            ->when($includeStatus && $this->statusFilter !== 'all', fn (Builder $query): Builder => $query->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function (Builder $query): Builder {
                $search = '%'.trim($this->search).'%';

                return $query->whereHas('student', function (Builder $studentQuery) use ($search): void {
                    $studentQuery->where('name', 'like', $search)->orWhere('user_code', 'like', $search);
                });
            })
            ->latest('id');
    }

    private function selectedAssignment(): ?CommunityServiceAssignment
    {
        if ($this->selectedAssignmentId === null) {
            return null;
        }

        return CommunityServiceAssignment::query()
            ->with([
                'student.department',
                'academicTerm',
                'assigner:id,name',
                'sessions.timeInScanner:id,name',
                'sessions.timeOutScanner:id,name',
            ])
            ->withSum([
                'sessions as rendered_hours' => fn (Builder $query): Builder => $query->where('status', CommunityServiceSession::STATUS_COMPLETED),
            ], 'rendered_hours')
            ->find($this->selectedAssignmentId);
    }
}
