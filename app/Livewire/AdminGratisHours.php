<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\GratisHour;
use App\Models\User;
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

    public string $dutyType = 'regular_duty';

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
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDutyTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTermFilter(): void
    {
        $this->resetPage();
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

        $this->editingEntryId = $entry->id;
        $this->userId = (string) $entry->user_id;
        $this->hours = (string) $entry->hours;
        $this->description = (string) ($entry->description ?? '');
        $this->dutyType = $entry->duty_type ?? 'regular_duty';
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
            'dutyType' => ['required', Rule::in(['regular_duty', 'advance_duty', 'beadle_credit'])],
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

        $termId = AcademicTerm::activeId()
            ?? throw new RuntimeException('No active academic term found.');

        $entry = $this->editingEntryId !== null
            ? GratisHour::query()->findOrFail($this->editingEntryId)
            : new GratisHour;

        $entry->fill([
            'user_id' => (int) $validated['userId'],
            'hours' => $validated['hours'],
            'description' => $validated['description'] !== '' ? $validated['description'] : null,
            'duty_type' => $validated['dutyType'],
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

        if ($entry->duty_type === 'advance_duty') {
            $this->ensurePermissionAccess('duty.advance.approve');
        } elseif ($entry->duty_type === 'beadle_credit') {
            $this->ensurePermissionAccess('beadle.credits.approve');
        }

        $entry->update([
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        $this->dispatch('toast', message: 'Entry verified successfully.', type: 'success');
    }

    public function unverifyEntry(int $id): void
    {
        $this->ensurePermissionAccess('gratis.hours.verify');

        $entry = GratisHour::query()->findOrFail($id);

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
        $this->showOnlyModal('showDeleteModal');
    }

    public function proceedDelete(): void
    {
        $this->ensurePermissionAccess('gratis.hours.manage');

        if ($this->pendingDeleteEntryId !== null) {
            $entry = GratisHour::query()->findOrFail($this->pendingDeleteEntryId);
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
        $this->dutyType = 'regular_duty';
        $this->userSearch = '';
    }
}
