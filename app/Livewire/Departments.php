<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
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
    use WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public bool $showDepartmentModal = false;

    public bool $isEditing = false;

    public ?int $editingDepartmentId = null;

    public string $name = '';

    public string $code = '';

    public string $description = '';

    public ?int $headUserId = null;

    private ?bool $hasCodeColumn = null;

    private ?bool $hasDescriptionColumn = null;

    public bool $showDeleteDepartmentModal = false;

    public ?int $pendingDeleteDepartmentId = null;

    public function mount(): void
    {
        $this->ensurePermissionAccess('departments.manage');
        $this->hasCodeColumn = Schema::hasColumn('departments', 'code');
        $this->hasDescriptionColumn = Schema::hasColumn('departments', 'description');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->ensurePermissionAccess('departments.manage');
        $this->resetForm();
        $this->showDepartmentModal = true;
        $this->isEditing = false;
    }

    public function openEditModal(int $departmentId): void
    {
        $this->ensurePermissionAccess('departments.manage');

        $department = Department::query()->findOrFail($departmentId);

        $this->editingDepartmentId = $department->id;
        $this->isEditing = true;
        $this->showDepartmentModal = true;
        $this->name = (string) $department->name;
        $this->code = (string) ($department->code ?? '');
        $this->description = (string) ($department->description ?? '');
        $this->headUserId = $department->head_user_id;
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
            'name' => trim($validated['name']),
            'head_user_id' => $validated['headUserId'],
        ];

        if ($this->hasCodeColumn()) {
            $payload['code'] = $this->nullableString((string) ($validated['code'] ?? ''));
        }

        if ($this->hasDescriptionColumn()) {
            $payload['description'] = $this->nullableString((string) ($validated['description'] ?? ''));
        }

        $department->fill($payload);

        $department->save();

        $this->closeDepartmentModal();
        $this->resetPage();
    }

    public function deleteDepartment(int $departmentId): void
    {
        $this->ensurePermissionAccess('departments.manage');

        $department = Department::query()->findOrFail($departmentId);
        $department->delete();
        $this->resetPage();
    }

    public function confirmDeleteDepartment(int $departmentId): void
    {
        $this->ensurePermissionAccess('departments.manage');
        $this->pendingDeleteDepartmentId = $departmentId;
        $this->showDeleteDepartmentModal = true;
    }

    public function cancelDeleteDepartment(): void
    {
        $this->showDeleteDepartmentModal = false;
        $this->pendingDeleteDepartmentId = null;
    }

    public function proceedDeleteDepartment(): void
    {
        $this->ensurePermissionAccess('departments.manage');

        if ($this->pendingDeleteDepartmentId !== null) {
            $this->deleteDepartment($this->pendingDeleteDepartmentId);
        }

        $this->cancelDeleteDepartment();
    }

    public function render(): View
    {
        return view('livewire.departments', [
            'departments' => $this->departmentsQuery()->simplePaginate($this->perPage),
            'departmentHeadOptions' => User::query()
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
            ->orderBy('name');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($this->editingDepartmentId)],
            'headUserId' => ['nullable', Rule::exists('users', 'id')],
        ];

        if ($this->hasCodeColumn()) {
            $rules['code'] = ['nullable', 'string', 'max:255', Rule::unique('departments', 'code')->ignore($this->editingDepartmentId)];
        }

        if ($this->hasDescriptionColumn()) {
            $rules['description'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'name.unique' => 'Department name already exists.',
            'code.unique' => 'Department code already exists.',
        ];
    }

    private function resetForm(): void
    {
        $this->editingDepartmentId = null;
        $this->isEditing = false;
        $this->name = '';
        $this->code = '';
        $this->description = '';
        $this->headUserId = null;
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
