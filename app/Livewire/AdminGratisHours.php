<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Livewire\Concerns\HasBulkSelection;
use App\Models\AcademicTerm;
use App\Models\GratisHour;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Services\ScholarshipAutomationService;
use App\Services\ScholarshipBulkApprovalDispatcher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Title('Gratis Hours Management')]
class AdminGratisHours extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use HandlesFilterDropdowns;
    use HasBulkSelection;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $dutyTypeFilter = 'all';

    public string $termFilter = 'current';

    public int $perPage = 15;

    public bool $showModal = false;

    public ?int $editingEntryId = null;

    public string $userId = '';

    public string $hours = '';

    public string $description = '';

    public string $userSearch = '';

    public bool $showDeleteModal = false;

    public ?int $pendingDeleteEntryId = null;

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess(['gratis.hours.manage', 'gratis.hours.verify']);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->resetBulkSelectionAfterFilterChange();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
        $this->resetBulkSelectionAfterFilterChange();
    }

    public function updatedDutyTypeFilter(): void
    {
        $this->resetPage();
        $this->resetBulkSelectionAfterFilterChange();
    }

    public function updatedTermFilter(): void
    {
        $this->resetPage();
        $this->resetBulkSelectionAfterFilterChange();
    }

    public function updatedSelectPage(bool $selected): void
    {
        $termId = $this->resolveTermId();
        $pageIds = $this->filteredEntriesQuery($termId)
            ->whereNull('verified_at')
            ->where('duty_type', '!=', 'beadle_credit')
            ->orderByDesc('created_at')
            ->paginate($this->perPage)
            ->getCollection()
            ->pluck('id')
            ->all();

        $this->applySelectPageForIds($selected, $pageIds);
    }

    public function bulkVerifySelected(): void
    {
        $this->ensurePermissionAccess('gratis.hours.verify');

        $ids = collect($this->selectedItemIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            $this->addError('bulk', 'Select at least one unverified entry.');

            return;
        }

        $dispatch = app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
            workflow: 'gratis_hour',
            recordIds: $ids,
            actor: auth()->user(),
            termId: $this->resolveTermId(),
        );

        $this->clearBulkSelection();

        if ($dispatch['mode'] === 'queued') {
            $this->dispatch('toast', message: "Queued {$dispatch['requested']} entries for verification.", type: 'success');

            return;
        }

        $approved = count($dispatch['approved']);
        $skipped = count($dispatch['skipped']);
        $this->dispatch(
            'toast',
            message: "{$approved} entry(ies) verified".($skipped > 0 ? ", {$skipped} skipped." : '.'),
            type: $skipped > 0 ? 'warning' : 'success',
        );
    }

    public function verifyAllPending(): void
    {
        $this->ensurePermissionAccess('gratis.hours.verify');

        $ids = [];
        $this->filteredEntriesQuery($this->resolveTermId())
            ->whereNull('verified_at')
            ->where('duty_type', '!=', 'beadle_credit')
            ->reorder('id')
            ->chunkById(200, function ($items) use (&$ids): void {
                foreach ($items as $item) {
                    $ids[] = (int) $item->id;
                }
            }, 'id');

        if ($ids === []) {
            $this->addError('bulk', 'No unverified entries match the current filters.');

            return;
        }

        $dispatch = app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
            workflow: 'gratis_hour',
            recordIds: $ids,
            actor: auth()->user(),
            termId: $this->resolveTermId(),
        );

        $this->clearBulkSelection();

        if ($dispatch['mode'] === 'queued') {
            $this->dispatch('toast', message: "Queued {$dispatch['requested']} entries for verification.", type: 'success');

            return;
        }

        $approved = count($dispatch['approved']);
        $this->dispatch('toast', message: "{$approved} entry(ies) verified.", type: 'success');
    }

    private function filteredEntriesQuery(?int $termId): Builder
    {
        return GratisHour::query()
            ->with(['user:id,name,user_code', 'verifier:id,name'])
            ->when(
                $termId !== null,
                fn (Builder $query): Builder => $query->forTerm($termId),
            )
            ->when(
                $this->statusFilter === 'verified',
                fn (Builder $query): Builder => $query->whereNotNull('verified_at'),
            )
            ->when(
                $this->statusFilter === 'unverified',
                fn (Builder $query): Builder => $query->whereNull('verified_at'),
            )
            ->when(
                $this->dutyTypeFilter !== 'all',
                fn (Builder $query): Builder => $query->ofType($this->dutyTypeFilter),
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
            );
    }

    /** @return array<int, string> */
    protected function filterDropdownProperties(): array
    {
        return ['statusFilter', 'dutyTypeFilter'];
    }

    public function render(): View
    {
        $termId = $this->resolveTermId();

        $entries = GratisHour::query()
            ->with(['user:id,name,user_code', 'verifier:id,name'])
            ->when(
                $termId !== null,
                fn (Builder $query): Builder => $query->forTerm($termId),
            )
            ->when(
                $this->statusFilter === 'verified',
                fn (Builder $query): Builder => $query->whereNotNull('verified_at'),
            )
            ->when(
                $this->statusFilter === 'unverified',
                fn (Builder $query): Builder => $query->whereNull('verified_at'),
            )
            ->when(
                $this->dutyTypeFilter !== 'all',
                fn (Builder $query): Builder => $query->ofType($this->dutyTypeFilter),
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
            ->orderByDesc('created_at')
            ->paginate($this->perPage);

        $students = [];
        if ($this->showModal) {
            $students = User::query()
                ->visibleTo(auth()->user())
                ->whereHas('roles', fn (Builder $q): Builder => $q->where('name', 'student'))
                ->when(
                    $this->userSearch !== '',
                    fn (Builder $q): Builder => $q->where(function (Builder $inner): void {
                        $inner
                            ->where('name', 'like', '%'.$this->userSearch.'%')
                            ->orWhere('user_code', 'like', '%'.$this->userSearch.'%')
                            ->orWhere('email', 'like', '%'.$this->userSearch.'%');
                    }),
                )
                ->orderBy('name')
                ->limit(20)
                ->get(['id', 'name', 'user_code']);
        }

        return view('livewire.admin-gratis-hours', [
            'entries' => $entries,
            'students' => $students,
            'termOptions' => $this->termOptions(),
            'currentTerm' => AcademicTerm::find($termId),
            'selectedDutyAssignment' => $this->selectedDutyAssignment(),
        ]);
    }

    public function openCreateModal(): void
    {
        $this->ensurePermissionAccess('gratis.hours.manage');

        $this->resetForm();
        $this->showOnlyModal('showModal');
    }

    public function openEditModal(int $id): void
    {
        $this->ensurePermissionAccess('gratis.hours.manage');

        $entry = GratisHour::query()->findOrFail($id);
        $this->ensureMutableEntry($entry);

        $this->editingEntryId = $entry->id;
        $this->userId = (string) $entry->user_id;
        $this->hours = (string) $entry->hours;
        $this->description = (string) ($entry->description ?? '');
        $this->showOnlyModal('showModal');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->ensurePermissionAccess('gratis.hours.manage');

        $validated = $this->validate([
            'userId' => ['required', 'integer', Rule::exists('users', 'id')],
            'hours' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $isStudent = User::query()
            ->visibleTo(auth()->user())
            ->whereKey($validated['userId'])
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'student'))
            ->exists();

        if (! $isStudent) {
            throw ValidationException::withMessages([
                'userId' => 'Select a student account.',
            ]);
        }

        $entry = $this->editingEntryId !== null
            ? GratisHour::query()->findOrFail($this->editingEntryId)
            : new GratisHour;

        if ($entry->exists) {
            $this->ensureMutableEntry($entry);
        }

        if ($this->editingEntryId !== null && (int) $entry->user_id !== (int) $validated['userId']) {
            throw ValidationException::withMessages([
                'userId' => 'A saved duty record cannot be reassigned to another student. Create a new record instead.',
            ]);
        }

        $termId = $this->editingEntryId !== null
            ? (int) $entry->academic_term_id
            : AcademicTerm::activeId() ?? throw new RuntimeException('No active academic term found.');
        $assignment = StudentDutyAssignment::query()
            ->where('student_id', (int) $validated['userId'])
            ->where('academic_term_id', $termId)
            ->first();

        if ($this->editingEntryId === null && $assignment === null) {
            throw ValidationException::withMessages([
                'userId' => 'Assign a duty track to this student before recording Gratis hours.',
            ]);
        }

        if ($assignment?->duty_type === 'beadle') {
            throw ValidationException::withMessages([
                'entry' => 'Historical duty records are read-only.',
            ]);
        }

        if ($assignment !== null && $entry->exists && $entry->duty_type !== $assignment->hourEntryType()) {
            throw ValidationException::withMessages([
                'userId' => 'This record belongs to a different duty track. Contact the Scholarship Office before editing it.',
            ]);
        }

        if ($entry->exists && $entry->student_duty_assignment_id !== null
            && (int) $entry->student_duty_assignment_id !== (int) $assignment?->id) {
            throw ValidationException::withMessages([
                'userId' => 'This record is no longer linked to the student’s current duty assignment.',
            ]);
        }

        $entry->fill([
            'user_id' => (int) $validated['userId'],
            'hours' => $validated['hours'],
            'description' => $validated['description'] !== '' ? $validated['description'] : null,
            'student_duty_assignment_id' => $assignment?->id,
            'duty_type' => $assignment?->hourEntryType() ?? $entry->duty_type,
        ]);

        if ($this->editingEntryId === null) {
            $entry->academic_term_id = $termId;
        }

        $entry->save();

        $this->closeModal();
        $this->dispatch('toast', message: $this->editingEntryId !== null
            ? 'Gratis hour entry updated successfully.'
            : 'Gratis hour entry created successfully.', type: 'success');
    }

    public function verifyEntry(int $id): void
    {
        $this->ensurePermissionAccess('gratis.hours.verify');

        $entry = GratisHour::query()->findOrFail($id);
        $this->ensureMutableEntry($entry);

        if ($entry->duty_type === 'advance_duty') {
            $this->ensurePermissionAccess('duty.advance.approve');
        }

        $this->ensureEntryMatchesCurrentAssignment($entry);

        $entry->update([
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
            (int) $entry->user_id,
            (int) $entry->academic_term_id,
        );

        $this->dispatch('toast', message: 'Entry verified successfully.', type: 'success');
    }

    public function unverifyEntry(int $id): void
    {
        $this->ensurePermissionAccess('gratis.hours.verify');

        $entry = GratisHour::query()->findOrFail($id);
        $this->ensureMutableEntry($entry);

        $entry->update([
            'verified_by' => null,
            'verified_at' => null,
        ]);

        $this->dispatch('toast', message: 'Entry verification removed.', type: 'warning');
    }

    public function confirmDelete(int $id): void
    {
        $this->ensurePermissionAccess('gratis.hours.manage');

        $this->pendingDeleteEntryId = $id;
        $this->ensureMutableEntry(GratisHour::query()->findOrFail($id));
        $this->showOnlyModal('showDeleteModal');
    }

    public function proceedDelete(): void
    {
        $this->ensurePermissionAccess('gratis.hours.manage');

        if ($this->pendingDeleteEntryId !== null) {
            $entry = GratisHour::query()->findOrFail($this->pendingDeleteEntryId);
            $this->ensureMutableEntry($entry);
            $entry->delete();
            $this->dispatch('toast', message: 'Entry deleted successfully.', type: 'success');
        }

        $this->showDeleteModal = false;
        $this->pendingDeleteEntryId = null;
    }

    private function resolveTermId(): ?int
    {
        if ($this->termFilter === 'all') {
            return null;
        }

        if (str_starts_with($this->termFilter, 'term:')) {
            return (int) str_replace('term:', '', $this->termFilter);
        }

        return AcademicTerm::activeId()
            ?? throw new RuntimeException('No active academic term found.');
    }

    /** @return array<string, string> */
    private function termOptions(): array
    {
        $options = [
            'current' => 'Current Active Term',
            'all' => 'All Terms',
        ];

        $termOptions = AcademicTerm::query()
            ->orderByDesc('academic_year_start')
            ->orderByDesc('id')
            ->get()
            ->mapWithKeys(fn (AcademicTerm $term): array => [
                'term:'.$term->id => $term->label,
            ])
            ->all();

        return [...$options, ...$termOptions];
    }

    private function resetForm(): void
    {
        $this->editingEntryId = null;
        $this->userId = '';
        $this->hours = '';
        $this->description = '';
        $this->userSearch = '';
    }

    private function selectedDutyAssignment(): ?StudentDutyAssignment
    {
        if ($this->userId === '') {
            return null;
        }

        $termId = $this->editingEntryId !== null
            ? GratisHour::query()->whereKey($this->editingEntryId)->value('academic_term_id')
            : AcademicTerm::activeId();

        if ($termId === null) {
            return null;
        }

        return StudentDutyAssignment::query()
            ->with('batch')
            ->where('student_id', (int) $this->userId)
            ->where('academic_term_id', (int) $termId)
            ->first();
    }

    private function ensureEntryMatchesCurrentAssignment(GratisHour $entry): void
    {
        $assignment = StudentDutyAssignment::query()
            ->where('student_id', $entry->user_id)
            ->where('academic_term_id', $entry->academic_term_id)
            ->first();

        if ($assignment === null
            || (int) $entry->student_duty_assignment_id !== (int) $assignment->id
            || $entry->duty_type !== $assignment->hourEntryType()) {
            throw ValidationException::withMessages([
                'entry' => 'This record does not match the student’s assigned duty track and cannot be verified.',
            ]);
        }
    }

    private function ensureMutableEntry(GratisHour $entry): void
    {
        if ($entry->duty_type === 'beadle_credit') {
            throw ValidationException::withMessages([
                'entry' => 'Historical duty records are read-only.',
            ]);
        }
    }
}
