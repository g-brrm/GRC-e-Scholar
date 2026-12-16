<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Models\Caregroup;
use App\Models\FellowshipSchedule;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Fellowship')]
class FellowshipCaregroup extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;

    private const STRUCTURE_PERMISSION = 'fellowship.structure.manage';

    public bool $embedded = false;

    public ?int $selectedFellowshipId = null;

    public bool $showDetailsPanel = false;

    public bool $showPastorModal = false;

    /** @var array<int, int|string> */
    public array $selectedPastorIds = [];

    public bool $showCaregroupModal = false;

    public ?int $editingCaregroupId = null;

    public string $caregroupName = '';

    public bool $showPeopleModal = false;

    public string $peopleSearch = '';

    /** @var array<int, int|string> */
    public array $selectedLeaderIds = [];

    /** @var array<int, int|string> */
    public array $selectedStudentIds = [];

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess([
            self::STRUCTURE_PERMISSION,
            'fellowship.schedules.manage',
            'fellowship.attendance.manage',
            'requirements.verify.group',
            'requirements.verify.pastoral',
            'caregroup.attendance.verify',
            'scholarship.attendance.sessions.manage',
            'scholarship.scanners.manage',
        ]);
        $this->selectedFellowshipId = FellowshipSchedule::query()
            ->orderByDesc('scheduled_date')
            ->orderByDesc('id')
            ->value('id');

    }

    public function render(): View
    {
        $selectedFellowship = ! $this->showDetailsPanel || $this->selectedFellowshipId === null
            ? null
            : FellowshipSchedule::query()
                ->with([
                    'academicTerm',
                    'pastors:id,name',
                    'caregroups' => fn ($query) => $query
                        ->with(['leaders:id,name', 'students:id,name'])
                        ->withCount(['leaders', 'students'])
                        ->orderBy('name'),
                ])
                ->withCount(['attendances', 'pastors', 'caregroups'])
                ->withCount(['attendances as attended_count' => fn (Builder $query): Builder => $query->where('attended', true)])
                ->find($this->selectedFellowshipId);

        return view('livewire.fellowship-caregroup', [
            'selectedFellowship' => $selectedFellowship,
            'pastors' => $this->showPastorModal ? $this->roleUsers('pastor') : collect(),
            'leaders' => $this->peopleSearchMatches()
                ? $this->roleUsers('cell_group_leader', $this->peopleSearch)
                : collect(),
            'students' => $this->peopleSearchMatches()
                ? $this->roleUsers('student', $this->peopleSearch)
                : collect(),
        ]);
    }

    #[On('fellowship-schedule-details-requested')]
    public function openDetailsPanel(int $scheduleId): void
    {
        $this->ensureAnyPermissionAccess([
            self::STRUCTURE_PERMISSION,
            'fellowship.schedules.manage',
            'fellowship.attendance.manage',
            'requirements.verify.group',
            'requirements.verify.pastoral',
            'caregroup.attendance.verify',
            'scholarship.attendance.sessions.manage',
            'scholarship.scanners.manage',
        ]);
        FellowshipSchedule::query()->findOrFail($scheduleId);

        $this->selectedFellowshipId = $scheduleId;
        $this->showDetailsPanel = true;
    }

    public function closeDetailsPanel(): void
    {
        $this->showDetailsPanel = false;
    }

    public function selectFellowship(int $fellowshipId): void
    {
        $this->ensureAnyPermissionAccess([
            self::STRUCTURE_PERMISSION,
            'fellowship.schedules.manage',
            'fellowship.attendance.manage',
            'requirements.verify.group',
            'requirements.verify.pastoral',
            'caregroup.attendance.verify',
            'scholarship.attendance.sessions.manage',
            'scholarship.scanners.manage',
        ]);
        FellowshipSchedule::query()->findOrFail($fellowshipId);

        $this->selectedFellowshipId = $fellowshipId;
        $this->resetValidation();
    }

    public function openPastorModal(): void
    {
        $this->ensurePermissionAccess(self::STRUCTURE_PERMISSION);
        $schedule = $this->selectedFellowship();

        $this->selectedPastorIds = $schedule->pastors()
            ->pluck('users.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $this->showOnlyModal('showPastorModal');
    }

    public function savePastors(): void
    {
        $this->ensurePermissionAccess(self::STRUCTURE_PERMISSION);
        $schedule = $this->selectedFellowship();
        $validated = $this->validate([
            'selectedPastorIds' => ['array'],
            'selectedPastorIds.*' => ['integer'],
        ]);

        $pastorIds = collect($this->preservedAssignmentIds(
            $schedule->pastors()->pluck('users.id')
        ))->merge($this->roleIds(
            $validated['selectedPastorIds'],
            'pastor',
            'selectedPastorIds',
        ))->unique()->values()->all();

        DB::transaction(fn (): array => $schedule->pastors()->sync($pastorIds));

        $this->showPastorModal = false;
        $this->selectedPastorIds = [];
        $this->resetValidation();
    }

    public function openCreateCaregroup(): void
    {
        $this->ensurePermissionAccess(self::STRUCTURE_PERMISSION);
        $this->selectedFellowship();
        $this->editingCaregroupId = null;
        $this->caregroupName = '';
        $this->resetValidation();
        $this->showOnlyModal('showCaregroupModal');
    }

    public function openEditCaregroup(int $caregroupId): void
    {
        $this->ensurePermissionAccess(self::STRUCTURE_PERMISSION);
        $caregroup = $this->caregroup($caregroupId);

        $this->editingCaregroupId = $caregroup->id;
        $this->caregroupName = $caregroup->name;
        $this->resetValidation();
        $this->showOnlyModal('showCaregroupModal');
    }

    public function saveCaregroup(): void
    {
        $this->ensurePermissionAccess(self::STRUCTURE_PERMISSION);
        $schedule = $this->selectedFellowship();
        $this->caregroupName = trim($this->caregroupName);

        $nameRule = Rule::unique('caregroups', 'name')
            ->where(fn ($query) => $query->where('fellowship_schedule_id', $schedule->id));

        if ($this->editingCaregroupId !== null) {
            $nameRule = $nameRule->ignore($this->editingCaregroupId);
        }

        $validated = $this->validate([
            'caregroupName' => ['required', 'string', 'max:255', $nameRule],
        ]);

        $caregroup = $this->editingCaregroupId === null
            ? new Caregroup
            : $this->caregroup($this->editingCaregroupId);

        $caregroup->fill([
            'fellowship_schedule_id' => $schedule->id,
            'name' => $validated['caregroupName'],
        ])->save();

        $this->closeCaregroupModal();
    }

    public function deleteCaregroup(int $caregroupId): void
    {
        $this->ensurePermissionAccess(self::STRUCTURE_PERMISSION);
        $this->caregroup($caregroupId)->delete();
        $this->closeCaregroupModal();
    }

    public bool $showDeleteCaregroupModal = false;

    public ?int $pendingDeleteCaregroupId = null;

    public string $pendingDeleteCaregroupName = '';

    public function confirmDeleteCaregroup(int $caregroupId): void
    {
        $this->ensurePermissionAccess(self::STRUCTURE_PERMISSION);
        $caregroup = $this->caregroup($caregroupId);
        $this->pendingDeleteCaregroupId = $caregroup->id;
        $this->pendingDeleteCaregroupName = (string) $caregroup->name;
        $this->showDeleteCaregroupModal = true;
    }

    public function cancelDeleteCaregroup(): void
    {
        $this->showDeleteCaregroupModal = false;
        $this->pendingDeleteCaregroupId = null;
        $this->pendingDeleteCaregroupName = '';
    }

    public function proceedDeleteCaregroup(): void
    {
        if ($this->pendingDeleteCaregroupId !== null) {
            $this->deleteCaregroup($this->pendingDeleteCaregroupId);
        }

        $this->cancelDeleteCaregroup();
    }

    public function openPeopleModal(int $caregroupId): void
    {
        $this->ensurePermissionAccess(self::STRUCTURE_PERMISSION);
        $caregroup = $this->caregroup($caregroupId);

        $this->editingCaregroupId = $caregroup->id;
        $this->selectedLeaderIds = $caregroup->leaders()
            ->pluck('users.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $this->selectedStudentIds = $caregroup->students()
            ->pluck('users.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $this->peopleSearch = '';
        $this->resetValidation();
        $this->showOnlyModal('showPeopleModal');
    }

    public function savePeople(): void
    {
        $this->ensurePermissionAccess(self::STRUCTURE_PERMISSION);
        $caregroup = $this->caregroup($this->editingCaregroupId);
        $validated = $this->validate([
            'selectedLeaderIds' => ['array'],
            'selectedLeaderIds.*' => ['integer'],
            'selectedStudentIds' => ['array'],
            'selectedStudentIds.*' => ['integer'],
        ]);

        $leaderIds = $this->roleIds(
            $validated['selectedLeaderIds'],
            'cell_group_leader',
            'selectedLeaderIds',
        );
        $studentIds = $this->roleIds(
            $validated['selectedStudentIds'],
            'student',
            'selectedStudentIds',
        );
        $leaderIds = collect($this->preservedAssignmentIds(
            $caregroup->leaders()->pluck('users.id')
        ))->merge($leaderIds)->unique()->values()->all();
        $studentIds = collect($this->preservedAssignmentIds(
            $caregroup->students()->pluck('users.id')
        ))->merge($studentIds)->unique()->values()->all();

        DB::transaction(function () use ($caregroup, $leaderIds, $studentIds): void {
            $caregroup->leaders()->sync($leaderIds);
            $caregroup->students()->sync($studentIds);
        });

        $this->closePeopleModal();
    }

    public function closePastorModal(): void
    {
        $this->showPastorModal = false;
        $this->selectedPastorIds = [];
        $this->resetValidation();
    }

    public function closeCaregroupModal(): void
    {
        $this->showCaregroupModal = false;
        $this->editingCaregroupId = null;
        $this->caregroupName = '';
        $this->resetValidation();
    }

    public function closePeopleModal(): void
    {
        $this->showPeopleModal = false;
        $this->editingCaregroupId = null;
        $this->peopleSearch = '';
        $this->selectedLeaderIds = [];
        $this->selectedStudentIds = [];
        $this->resetValidation();
    }

    private function selectedFellowship(): FellowshipSchedule
    {
        if ($this->selectedFellowshipId === null) {
            throw ValidationException::withMessages([
                'selectedFellowshipId' => 'Select a fellowship first.',
            ]);
        }

        return FellowshipSchedule::query()->findOrFail($this->selectedFellowshipId);
    }

    private function caregroup(?int $caregroupId): Caregroup
    {
        if ($caregroupId === null) {
            throw ValidationException::withMessages([
                'editingCaregroupId' => 'Select a caregroup first.',
            ]);
        }

        return Caregroup::query()
            ->where('fellowship_schedule_id', $this->selectedFellowship()->id)
            ->findOrFail($caregroupId);
    }

    /**
     * @return Collection<int, User>
     */
    private function roleUsers(string $role, ?string $search = null): Collection
    {
        return User::query()
            ->visibleTo(auth()->user())
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', $role))
            ->when(filled($search), fn (Builder $query): Builder => $query->where(function (Builder $match) use ($search): void {
                $term = '%'.trim((string) $search).'%';
                $match->where('name', 'like', $term)
                    ->orWhere('user_code', 'like', $term);
            }))
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'user_code']);
    }

    private function peopleSearchMatches(): bool
    {
        return $this->showPeopleModal && mb_strlen(trim($this->peopleSearch)) >= 2;
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int, int>
     */
    private function roleIds(array $ids, string $role, string $field): array
    {
        $requestedIds = collect($ids)
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        $validIds = User::query()
            ->visibleTo(auth()->user())
            ->whereIn('id', $requestedIds)
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', $role))
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values();

        if ($validIds->count() !== $requestedIds->count()) {
            throw ValidationException::withMessages([
                $field => 'Selected accounts do not match the required role.',
            ]);
        }

        return $validIds->all();
    }

    /**
     * Keep assignments that this actor is not allowed to see or remove.
     *
     * @param  iterable<int, int|string>  $ids
     * @return array<int, int>
     */
    private function preservedAssignmentIds(iterable $ids): array
    {
        $assignedIds = collect($ids)
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        if ($assignedIds->isEmpty()) {
            return [];
        }

        $visibleIds = User::query()
            ->visibleTo(auth()->user())
            ->whereKey($assignedIds)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id);

        return $assignedIds->diff($visibleIds)->values()->all();
    }
}
