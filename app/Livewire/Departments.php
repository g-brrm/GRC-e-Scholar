<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\Department;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Departments')]
class Departments extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use HandlesFilterDropdowns;
    use WithPagination;

    public string $search = '';

    public string $headFilter = 'all';

    public string $codeFilter = 'all';

    public string $userFilter = 'all';

    public int $perPage = 10;

    public bool $showDepartmentModal = false;

    public bool $isEditing = false;

    public ?int $editingDepartmentId = null;

    public string $departmentName = '';

    public string $departmentCode = '';

    public string $departmentDescription = '';

    public string $headUserId = '';

    private ?bool $hasCodeColumn = null;

    private ?bool $hasDescriptionColumn = null;

    public bool $showDeleteDepartmentModal = false;

    public ?int $pendingDeleteDepartmentId = null;

    public bool $selectPage = false;

    /** @var array<int, int> */
    public array $selectedDepartmentIds = [];

    public bool $showDeleteSelectedDepartmentsModal = false;

    public function mount(): void
    {
        $this->ensurePermissionAccess('departments.manage');
        $this->hasCodeColumn = Schema::hasColumn('departments', 'code');
        $this->hasDescriptionColumn = Schema::hasColumn('departments', 'description');

        $editDepartmentId = request()->integer('edit');
        $openCreateModal = request()->boolean('create');

        if ($editDepartmentId > 0 && Department::query()->whereKey($editDepartmentId)->exists()) {
            $this->openEditModal($editDepartmentId);
        } elseif ($openCreateModal) {
            $this->openCreateModal();
        }
    }

    public function updatedSearch(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedHeadFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCodeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedUserFilter(): void
    {
        $this->resetPage();
    }

    protected function filterDropdownProperties(): array
    {
        return ['headFilter', 'codeFilter', 'userFilter'];
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->headFilter = 'all';
        $this->codeFilter = 'all';
        $this->userFilter = 'all';
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedSelectPage(bool $value): void
    {
        $this->selectedDepartmentIds = $value ? $this->currentDepartmentIds() : [];
    }

    public function updatedSelectedDepartmentIds(): void
    {
        $currentIds = $this->currentDepartmentIds();

        $this->selectedDepartmentIds = array_values(array_intersect($this->selectedDepartmentIds, $currentIds));
        $this->selectPage = count($currentIds) > 0 && count($this->selectedDepartmentIds) === count($currentIds);
    }

    public function openCreateModal(): void
    {
        $this->ensurePermissionAccess('departments.manage');
        $this->resetForm();
        $this->showOnlyModal('showDepartmentModal');
        $this->isEditing = false;
    }

    public function openEditModal(int $departmentId): void
    {
        $this->ensurePermissionAccess('departments.manage');

        $department = Department::query()->findOrFail($departmentId);

        $this->editingDepartmentId = $department->id;
        $this->isEditing = true;
        $this->showOnlyModal('showDepartmentModal');
        $this->departmentName = (string) $department->name;
        $this->departmentCode = (string) ($department->code ?? '');
        $this->departmentDescription = (string) ($department->description ?? '');
        $this->headUserId = $department->head_user_id === null ? '' : (string) $department->head_user_id;
    }

    public function closeDepartmentModal(): void
    {
        $this->ensurePermissionAccess('departments.manage');
        $this->showDepartmentModal = false;
        $this->resetValidation();
        $this->resetForm();
    }

    public function saveDepartment(): void
    {
        $this->ensurePermissionAccess('departments.manage');
        $validated = $this->validate($this->rules(), $this->validationMessages());

        $department = $this->editingDepartmentId !== null
            ? Department::query()->findOrFail($this->editingDepartmentId)
            : new Department;

        $payload = [
            'name' => trim($validated['departmentName']),
            'head_user_id' => filled($validated['headUserId']) ? (int) $validated['headUserId'] : null,
        ];

        if ($this->hasCodeColumn()) {
            $payload['code'] = $this->nullableString((string) ($validated['departmentCode'] ?? ''));
        }

        if ($this->hasDescriptionColumn()) {
            $payload['description'] = $this->nullableString((string) ($validated['departmentDescription'] ?? ''));
        }

        $department->fill($payload);

        $department->save();

        $this->closeDepartmentModal();
        $this->resetPage();

        $this->redirectRoute('departments');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveDepartmentPayload(array $payload): void
    {
        $this->ensurePermissionAccess('departments.manage');

        $departmentId = (int) ($payload['id'] ?? 0);

        $this->editingDepartmentId = $departmentId > 0 ? $departmentId : null;
        $this->isEditing = $this->editingDepartmentId !== null;
        $this->departmentName = (string) ($payload['name'] ?? '');
        $this->departmentCode = (string) ($payload['code'] ?? '');
        $this->departmentDescription = (string) ($payload['description'] ?? '');
        $headUserId = $payload['headUserId'] ?? null;
        $this->headUserId = $headUserId === null || $headUserId === '' ? '' : (string) $headUserId;

        $this->showOnlyModal('showDepartmentModal');
        $this->saveDepartment();
    }

    public function deleteDepartment(int $departmentId): void
    {
        $this->ensurePermissionAccess('departments.manage');

        $department = Department::query()->findOrFail($departmentId);
        $department->delete();
        $this->clearSelection();
        $this->resetPage();
    }

    public function confirmDeleteDepartment(int $departmentId): void
    {
        $this->ensurePermissionAccess('departments.manage');
        $this->pendingDeleteDepartmentId = $departmentId;
        $this->showOnlyModal('showDeleteDepartmentModal');
    }

    public function confirmDeleteSelectedDepartments(): void
    {
        $this->ensurePermissionAccess('departments.manage');

        if ($this->selectedDepartmentIds === []) {
            return;
        }

        $this->showOnlyModal('showDeleteSelectedDepartmentsModal');
    }

    public function cancelDeleteDepartment(): void
    {
        $this->showDeleteDepartmentModal = false;
        $this->pendingDeleteDepartmentId = null;
    }

    public function cancelDeleteSelectedDepartments(): void
    {
        $this->showDeleteSelectedDepartmentsModal = false;
    }

    public function proceedDeleteDepartment(): void
    {
        $this->ensurePermissionAccess('departments.manage');

        if ($this->pendingDeleteDepartmentId !== null) {
            $this->deleteDepartment($this->pendingDeleteDepartmentId);
        }

        $this->cancelDeleteDepartment();
    }

    public function proceedDeleteSelectedDepartments(): void
    {
        $this->ensurePermissionAccess('departments.manage');

        if ($this->selectedDepartmentIds === []) {
            $this->cancelDeleteSelectedDepartments();

            return;
        }

        Department::query()->whereKey($this->selectedDepartmentIds)->delete();

        $this->cancelDeleteSelectedDepartments();
        $this->clearSelection();
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.departments', [
            'departments' => $this->departmentsQuery()->paginate($this->perPage),
            'departmentStats' => [
                ['label' => 'Total Departments', 'value' => Department::query()->count(), 'icon' => 'building-office-2', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                ['label' => 'With Department Head', 'value' => Department::query()->whereNotNull('head_user_id')->count(), 'icon' => 'lock-open', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                ['label' => 'Without Department Head', 'value' => Department::query()->whereNull('head_user_id')->count(), 'icon' => 'pause-circle', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
                ['label' => 'Assigned Users', 'value' => User::query()->visibleTo(auth()->user())->whereNotNull('department_id')->count(), 'icon' => 'users', 'iconClass' => 'bg-red-500/15 text-red-600 dark:text-red-400'],
            ],
            'departmentHeadOptions' => User::query()
                ->visibleTo(auth()->user())
                ->role('department_head')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray(),
            'hasCodeColumn' => $this->hasCodeColumn(),
            'hasDescriptionColumn' => $this->hasDescriptionColumn(),
        ]);
    }

    private function departmentsQuery(): Builder
    {
        $hasCodeColumn = $this->hasCodeColumn();

        return Department::query()
            ->with('head:id,name')
            ->withCount('users')
            ->when(
                $this->search !== '',
                fn (Builder $query): Builder => $query->where(function (Builder $inner) use ($hasCodeColumn): void {
                    $inner
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhereHas('head', fn (Builder $headQuery): Builder => $headQuery->where('name', 'like', '%'.$this->search.'%'));
                    if ($hasCodeColumn) {
                        $inner->orWhere('code', 'like', '%'.$this->search.'%');
                    }
                })
            )
            ->when($this->headFilter === 'assigned', fn (Builder $query): Builder => $query->whereNotNull('head_user_id'))
            ->when($this->headFilter === 'unassigned', fn (Builder $query): Builder => $query->whereNull('head_user_id'))
            ->when($this->hasCodeColumn() && $this->codeFilter === 'with-code', fn (Builder $query): Builder => $query->whereNotNull('code')->where('code', '<>', ''))
            ->when($this->hasCodeColumn() && $this->codeFilter === 'without-code', fn (Builder $query): Builder => $query->where(function (Builder $inner): void {
                $inner->whereNull('code')->orWhere('code', '');
            }))
            ->when($this->userFilter === 'with-users', fn (Builder $query): Builder => $query->has('users'))
            ->when($this->userFilter === 'without-users', fn (Builder $query): Builder => $query->doesntHave('users'))
            ->orderBy('name');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        $rules = [
            'departmentName' => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($this->editingDepartmentId)],
            'headUserId' => ['nullable', Rule::exists('users', 'id')],
        ];

        if ($this->hasCodeColumn()) {
            $rules['departmentCode'] = ['nullable', 'string', 'max:255', Rule::unique('departments', 'code')->ignore($this->editingDepartmentId)];
        }

        if ($this->hasDescriptionColumn()) {
            $rules['departmentDescription'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'departmentName.unique' => 'Department name already exists.',
            'departmentCode.unique' => 'Department code already exists.',
        ];
    }

    private function resetForm(): void
    {
        $this->editingDepartmentId = null;
        $this->isEditing = false;
        $this->departmentName = '';
        $this->departmentCode = '';
        $this->departmentDescription = '';
        $this->headUserId = '';
    }

    /**
     * @return array<int, int>
     */
    private function currentDepartmentIds(): array
    {
        return $this->departmentsQuery()
            ->simplePaginate($this->perPage)
            ->getCollection()
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->all();
    }

    private function clearSelection(): void
    {
        $this->selectPage = false;
        $this->selectedDepartmentIds = [];
    }

    private function nullableString(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function hasCodeColumn(): bool
    {
        return (bool) $this->hasCodeColumn;
    }

    private function hasDescriptionColumn(): bool
    {
        return (bool) $this->hasDescriptionColumn;
    }
}
