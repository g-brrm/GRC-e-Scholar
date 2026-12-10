<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\ScholarshipScannerAssignment;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Scanner Assignments')]
class ScholarshipScannerAssignments extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;
    use WithPagination;

    /** @var array<string, string> */
    public const AREAS = [
        'SA' => 'SA',
        'Housekeeping' => 'Housekeeping',
    ];

    /** Rendered inside the Fellowship & Caregroup module: hide the standalone breadcrumb. */
    public bool $embedded = false;

    public string $search = '';

    public int $perPage = 15;

    public string $statusFilter = 'active';

    public string $assignmentArea = 'SA';

    public bool $showRevokeModal = false;

    public ?int $pendingRevokeUserId = null;

    public string $pendingRevokeArea = '';

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
        $this->ensurePermissionAccess('scholarship.scanners.manage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'active';
        $this->resetPage();
    }

    protected function filterDropdownProperties(): array
    {
        return ['statusFilter'];
    }

    public function assignScanner(int $userId): void
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');
        $this->validate(['assignmentArea' => [Rule::in(array_keys(self::AREAS))]]);

        $assignmentArea = $this->assignmentArea;
        DB::transaction(function () use ($userId, $assignmentArea): void {
            $employee = User::query()
                ->visibleTo(auth()->user())
                ->whereKey($userId)
                ->where('status', 'active')
                ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'employee'))
                ->lockForUpdate()
                ->first();

            if ($employee === null) {
                throw ValidationException::withMessages([
                    'scanner' => 'Only active employee accounts can be assigned as scanners.',
                ]);
            }

            $assignmentExists = ScholarshipScannerAssignment::query()
                ->where('user_id', $employee->id)
                ->where('area', $assignmentArea)
                ->lockForUpdate()
                ->exists();

            if ($assignmentExists) {
                throw ValidationException::withMessages([
                    'scanner' => 'This employee is already assigned to that scanning area.',
                ]);
            }

            $employee->load('permissions');
            $alreadyHasTerminalAccess = $employee->hasDirectPermission('attendance.terminal.use');
            $capabilityOwnedByAssignment = ! $alreadyHasTerminalAccess
                || ScholarshipScannerAssignment::query()
                    ->where('user_id', $employee->id)
                    ->where('permission_granted_by_assignment', true)
                    ->exists();

            ScholarshipScannerAssignment::query()->create([
                'user_id' => $employee->id,
                'area' => $assignmentArea,
                'assigned_by' => auth()->id(),
                'permission_granted_by_assignment' => $capabilityOwnedByAssignment,
            ]);

            if (! $alreadyHasTerminalAccess) {
                $employee->givePermissionTo('attendance.terminal.use');
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scanner_assigned',
                auth()->user(),
                $employee,
                ['area' => $assignmentArea],
            );

        });
    }

    public function confirmRevokeScanner(int $userId, string $area): void
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');
        $this->validateArea($area);
        $this->pendingRevokeUserId = $userId;
        $this->pendingRevokeArea = $area;
        $this->showRevokeModal = true;
    }

    public function cancelRevokeScanner(): void
    {
        $this->showRevokeModal = false;
        $this->pendingRevokeUserId = null;
        $this->pendingRevokeArea = '';
    }

    public function proceedRevokeScanner(): void
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');

        if ($this->pendingRevokeUserId === null || $this->pendingRevokeArea === '') {
            $this->cancelRevokeScanner();

            return;
        }

        $this->revokeScanner($this->pendingRevokeUserId, $this->pendingRevokeArea);
        $this->cancelRevokeScanner();
    }

    public function revokeScanner(int $userId, string $area): void
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');
        $this->validateArea($area);

        DB::transaction(function () use ($userId, $area): void {
            $employee = User::query()
                ->visibleTo(auth()->user())
                ->whereKey($userId)
                ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'employee'))
                ->lockForUpdate()
                ->firstOrFail();

            $assignment = ScholarshipScannerAssignment::query()
                ->where('user_id', $employee->id)
                ->where('area', $area)
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                throw ValidationException::withMessages([
                    'scanner' => 'Scanner assignment not found.',
                ]);
            }

            $permissionOwnedByAssignment = $assignment->permission_granted_by_assignment;
            $assignment->delete();

            $remainingAssignments = ScholarshipScannerAssignment::query()
                ->where('user_id', $employee->id)
                ->lockForUpdate()
                ->get();

            $employee->load('permissions');

            if ($remainingAssignments->isNotEmpty()) {
                if (! $employee->hasDirectPermission('attendance.terminal.use')) {
                    $employee->givePermissionTo('attendance.terminal.use');
                }
            } elseif ($permissionOwnedByAssignment) {
                $employee->revokePermissionTo('attendance.terminal.use');
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scanner_revoked',
                auth()->user(),
                $employee,
                ['area' => $area],
            );

        });
    }

    public function render(): View
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');

        return view('livewire.scholarship-scanner-assignments', [
            'employees' => $this->employeeQuery()->paginate($this->perPage),
            'assignmentAreas' => self::AREAS,
        ]);
    }

    private function employeeQuery(): Builder
    {
        return User::query()
            ->visibleTo(auth()->user())
            ->with(['scholarshipScannerAssignments', 'department:id,name'])
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'employee'))
            ->when(
                $this->search !== '',
                fn (Builder $query): Builder => $query->where(function (Builder $searchQuery): void {
                    $searchQuery
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                }),
            )
            ->when($this->statusFilter !== 'all', fn (Builder $query): Builder => $query->where('status', $this->statusFilter))
            ->orderBy('name');
    }

    private function validateArea(string $area): void
    {
        validator(['area' => $area], [
            'area' => [Rule::in(array_keys(self::AREAS))],
        ])->validate();
    }
}
