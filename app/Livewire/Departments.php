<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\Department;
use App\Models\User;
use App\Services\DepartmentDirectory;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    public bool $showTerminalAccessModal = false;

    public ?int $terminalAccessDepartmentId = null;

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

    public bool $terminalAccessOnly = false;

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess(['departments.manage', 'attendance.terminal.assign.department']);
        $user = auth()->user();
        $this->terminalAccessOnly = ! $user?->hasEffectivePermission('departments.manage')
            && $user?->hasEffectivePermission('attendance.terminal.assign.department');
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

    public function openTerminalAccess(int $departmentId): void
    {
        $this->ensurePermissionAccess('attendance.terminal.assign.department');
        $directory = app(DepartmentDirectory::class);
        $canonicalId = $directory->canonicalDepartmentIdFor($departmentId);
        abort_if($canonicalId === null, 404);

        if (! $this->canViewAllDepartments()) {
            $ownDepartmentIds = $directory->departmentIdsFor((int) (auth()->user()?->department_id ?? 0));
            abort_unless(in_array($departmentId, $ownDepartmentIds, true), 403);
        }

        $this->terminalAccessDepartmentId = $canonicalId;
        $this->showTerminalAccessModal = true;
    }

    public function closeTerminalAccess(): void
    {
        $this->showTerminalAccessModal = false;
        $this->terminalAccessDepartmentId = null;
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
        $this->selectPage = $value;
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

        $canonicalId = app(DepartmentDirectory::class)->canonicalDepartmentIdFor($departmentId) ?? $departmentId;
        $department = Department::query()->findOrFail($canonicalId);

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
        $this->departmentName = DepartmentDirectory::canonicalName(trim($this->departmentName));
        $validated = $this->validate($this->rules(), $this->validationMessages());

        $isUpdate = $this->editingDepartmentId !== null;
        $department = $isUpdate
            ? Department::query()->findOrFail($this->editingDepartmentId)
            : new Department;

        $headId = filled($validated['headUserId']) ? (int) $validated['headUserId'] : null;
        if ($headId !== null && ! User::query()->whereKey($headId)->whereHas('roles', fn (Builder $q): Builder => $q->where('name', 'department_head'))->exists()) {
            throw ValidationException::withMessages([
                'headUserId' => 'Selected department head must have the department_head role.',
            ]);
        }

        $payload = [
            'name' => trim($validated['departmentName']),
            'head_user_id' => $headId,
        ];

        if ($this->hasCodeColumn()) {
            $payload['code'] = $this->nullableString((string) ($validated['departmentCode'] ?? ''));
        }

        if ($this->hasDescriptionColumn()) {
            $payload['description'] = $this->nullableString((string) ($validated['departmentDescription'] ?? ''));
        }

        $department->fill($payload);

        $department->save();

        app(SecurityAuditService::class)->record(
            'departments',
            $isUpdate ? 'department_updated' : 'department_created',
            auth()->user(),
            $department,
            ['name' => $department->name, 'head_user_id' => $headId],
        );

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
        $departmentId = $departmentId > 0
            ? (app(DepartmentDirectory::class)->canonicalDepartmentIdFor($departmentId) ?? $departmentId)
            : 0;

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
        $directoryIds = app(DepartmentDirectory::class)->departmentIdsFor($department->id);

        if (User::query()->whereIn('department_id', $directoryIds)->exists()) {
            throw ValidationException::withMessages([
                'department' => "Department '{$department->name}' cannot be deleted while users are assigned to it.",
            ]);
        }

        $name = $department->name;
        Department::query()->whereKey($directoryIds)->delete();

        app(SecurityAuditService::class)->record(
            'departments',
            'department_deleted',
            auth()->user(),
            $department,
            ['name' => $name, 'deleted_ids' => $directoryIds],
        );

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
            try {
                $this->deleteDepartment($this->pendingDeleteDepartmentId);
                $this->dispatch('toast', message: 'Department deleted.', type: 'success');
            } catch (ValidationException $exception) {
                $message = collect($exception->errors())->flatten()->first() ?? 'Department cannot be deleted.';
                $this->dispatch('toast', message: (string) $message, type: 'warning');
            }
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

        $deletedCount = 0;
        $directory = app(DepartmentDirectory::class);
        foreach ($this->selectedDepartmentIds as $selectedId) {
            $dept = Department::query()->find((int) $selectedId);
            if ($dept === null) {
                continue;
            }
            $directoryIds = $directory->departmentIdsFor($dept->id);
            if (User::query()->whereIn('department_id', $directoryIds)->exists()) {
                continue;
            }
            Department::query()->whereKey($directoryIds)->delete();
            app(SecurityAuditService::class)->record(
                'departments',
                'department_deleted',
                auth()->user(),
                $dept,
                ['name' => $dept->name, 'deleted_ids' => $directoryIds],
            );
            $deletedCount++;
        }

        $this->cancelDeleteSelectedDepartments();
        $this->clearSelection();
        $this->resetPage();
        $this->dispatch('toast', message: "{$deletedCount} department(s) deleted.", type: 'success');
    }

    public function render(): View
    {
        $directory = app(DepartmentDirectory::class);
        $visibleDepartments = $this->visibleDepartments($directory);
        $filteredDepartments = $this->departmentsQuery($visibleDepartments);
        $currentPage = $this->getPage();
        $departments = new LengthAwarePaginator(
            $filteredDepartments->forPage($currentPage, $this->perPage)->values(),
            $filteredDepartments->count(),
            $this->perPage,
            $currentPage,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => 'page'],
        );
        $departments->appends(request()->query());
        $visibleDepartmentIds = $visibleDepartments
            ->flatMap(fn (Department $department): array => (array) $department->directory_ids)
            ->unique()
            ->values()
            ->all();

        return view('livewire.departments', [
            'departments' => $departments,
            'departmentStats' => [
                ['label' => 'Total Departments', 'value' => $visibleDepartments->count(), 'icon' => 'building-office-2', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                ['label' => 'With Department Head', 'value' => $visibleDepartments->filter(fn (Department $department): bool => $department->head !== null)->count(), 'icon' => 'lock-open', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                ['label' => 'Without Department Head', 'value' => $visibleDepartments->filter(fn (Department $department): bool => $department->head === null)->count(), 'icon' => 'pause-circle', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
                ['label' => 'Assigned Users', 'value' => User::query()->visibleTo(auth()->user())->whereIn('department_id', $visibleDepartmentIds)->count(), 'icon' => 'users', 'iconClass' => 'bg-red-500/15 text-red-600 dark:text-red-400'],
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

    private function departmentsQuery(?Collection $departments = null): Collection
    {
        $departments ??= $this->visibleDepartments(app(DepartmentDirectory::class));
        $search = mb_strtolower(trim($this->search));

        return $departments
            ->filter(function (Department $department) use ($search): bool {
                if ($this->headFilter === 'assigned' && $department->head === null) {
                    return false;
                }

                if ($this->headFilter === 'unassigned' && $department->head !== null) {
                    return false;
                }

                if ($this->hasCodeColumn() && $this->codeFilter === 'with-code' && blank($department->code)) {
                    return false;
                }

                if ($this->hasCodeColumn() && $this->codeFilter === 'without-code' && filled($department->code)) {
                    return false;
                }

                if ($this->userFilter === 'with-users' && (int) $department->users_count === 0) {
                    return false;
                }

                if ($this->userFilter === 'without-users' && (int) $department->users_count > 0) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                return collect((array) $department->directory_names)
                    ->push((string) $department->directory_label, (string) $department->code, (string) $department->head?->name)
                    ->contains(fn (string $value): bool => str_contains(mb_strtolower($value), $search));
            })
            ->values();
    }

    private function visibleDepartments(DepartmentDirectory $directory): Collection
    {
        $departments = $directory->departments();

        if ($this->terminalAccessOnly) {
            $departmentIds = $directory->departmentIdsFor((int) (auth()->user()?->department_id ?? 0));

            return $departments
                ->filter(fn (Department $department): bool => count(array_intersect((array) $department->directory_ids, $departmentIds)) > 0)
                ->values();
        }

        return $departments;
    }

    private function canViewAllDepartments(): bool
    {
        $user = auth()->user();

        return $user?->hasAnyRole(['superadmin', 'admin'])
            || $user?->hasEffectivePermission('attendance.logs.view.all');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        $rules = [
            'departmentName' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9][a-zA-Z0-9&.,\-\/\s()]*$/', Rule::unique('departments', 'name')->ignore($this->editingDepartmentId)],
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
            'departmentName.regex' => 'Department name may only contain letters, numbers, spaces, and standard punctuation (& . , - / ( )).',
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
            ->forPage($this->getPage(), $this->perPage)
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->all();
    }

    public function clearSelection(): void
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
