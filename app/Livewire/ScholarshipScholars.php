<?php

namespace App\Livewire;

use App\Enums\TeamRole;
use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\RevealsGeneratedPassword;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\CommunityServiceAssignment;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Services\AttendanceOverrideService;
use App\Services\CommunityServiceService;
use App\Services\DepartmentDirectory;
use App\Services\SecurityAuditService;
use App\Services\UserPasswordResetService;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Scholars')]
class ScholarshipScholars extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use RevealsGeneratedPassword;
    use WithPagination;

    public string $search = '';

    public string $yearLevelFilter = 'all';

    public string $factionFilter = 'all';

    public string $departmentFilter = 'all';

    public string $statusFilter = 'all';

    public int $perPage = 15;

    public bool $selectPage = false;

    /** @var array<int, int> */
    public array $selectedScholarIds = [];

    public bool $showEditModal = false;

    public bool $showViewScholarModal = false;

    public bool $showAttendanceOverrideModal = false;

    public bool $showResetScholarPasswordModal = false;

    public bool $showBulkDeactivateModal = false;

    public bool $showBulkUpdateModal = false;

    public bool $showCommunityServiceModal = false;

    public bool $showBulkCommunityServiceModal = false;

    public bool $showBulkTeamModal = false;

    public string $bulkTeamId = '';

    public bool $showBulkEnrollModal = false;

    public string $bulkYearLevel = '';

    public string $bulkDepartmentId = '';

    public string $bulkScholarshipType = '';

    public string $bulkScholarshipValue = '';

    public string $bulkDutyType = '';

    public string $bulkFaction = '';

    public ?int $communityServiceStudentId = null;

    public string $communityServiceStudentLabel = '';

    public string $communityServiceHours = '';

    public string $communityServiceReason = '';

    public string $bulkCommunityServiceHours = '';

    public string $bulkCommunityServiceReason = '';

    public ?int $pendingResetScholarPasswordId = null;

    public ?int $editingScholarId = null;

    public ?int $viewingScholarId = null;

    public bool $studentIdRequired = false;

    public string $studentId = '';

    public string $firstName = '';

    public string $middleName = '';

    public string $lastName = '';

    public string $email = '';

    public string $yearLevel = '';

    public string $courseProgram = '';

    public string $gender = '';

    public string $faction = '';

    public string $scholarshipValue = '';

    public string $scholarshipType = '';

    public string $dutyType = '';

    public string $contactNo = '';

    public string $address = '';

    public string $church = '';

    public string $fellowship = '';

    public string $caregroup = '';

    public string $status = 'active';

    public ?int $overrideStudentId = null;

    public string $overrideLogDate = '';

    public string $overrideTimeIn = '';

    public string $overrideTimeOut = '';

    public string $overrideReason = '';

    public function mount(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');
    }

    public function updatedSearch(): void
    {
        $this->selectPage = false;
        $this->resetPage();
    }

    public function updatedYearLevelFilter(): void
    {
        $this->selectPage = false;
        $this->resetPage();
    }

    public function updatedFactionFilter(): void
    {
        $this->selectPage = false;
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->selectPage = false;
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->selectPage = false;
        $this->resetPage();
    }

    public function clearSelection(): void
    {
        $this->selectedScholarIds = [];
        $this->selectPage = false;
        $this->resetValidation('bulk');
    }

    public function selectedHasActive(): bool
    {
        if ($this->selectedScholarIds === []) {
            return false;
        }

        return $this->studentQuery()
            ->whereIn('id', $this->selectedScholarIds)
            ->where('status', 'active')
            ->exists();
    }

    public function selectedHasInactive(): bool
    {
        if ($this->selectedScholarIds === []) {
            return false;
        }

        return $this->studentQuery()
            ->whereIn('id', $this->selectedScholarIds)
            ->where('status', '!=', 'active')
            ->exists();
    }

    public function hasActiveFilters(): bool
    {
        return trim($this->search) !== ''
            || $this->yearLevelFilter !== 'all'
            || $this->factionFilter !== 'all'
            || $this->departmentFilter !== 'all'
            || $this->statusFilter !== 'all';
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'yearLevelFilter', 'factionFilter', 'departmentFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function toggleScholarStatus(int $scholarId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $scholar = $this->studentQuery()->findOrFail($scholarId);
        $nextStatus = $scholar->status === 'active' ? 'inactive' : 'active';

        $scholar->update(['status' => $nextStatus]);
        app(SecurityAuditService::class)->record(
            'scholarship',
            'scholar_status_toggled',
            auth()->user(),
            $scholar,
            ['status' => $nextStatus],
        );

        $this->dispatch('toast', message: "Scholar marked {$nextStatus}.", type: 'success');
    }

    public function updatedSelectPage(bool $selected): void
    {
        if (! $selected) {
            $this->selectedScholarIds = [];

            return;
        }

        $this->selectedScholarIds = $this->filteredStudentQuery()
            ->orderBy('name')
            ->paginate($this->perPage)
            ->getCollection()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function openBulkDeactivateModal(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        if ($this->selectedScholarIds === []) {
            $this->addError('bulk', 'Select at least one scholar.');

            return;
        }

        $this->showOnlyModal('showBulkDeactivateModal');
    }

    public function cancelBulkDeactivate(): void
    {
        $this->showBulkDeactivateModal = false;
    }

    public function confirmDeactivateScholar(int $scholarId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');
        $this->selectedScholarIds = [$scholarId];
        $this->confirmBulkDeactivate();
    }

    public function confirmBulkDeactivate(): void
    {
        $this->showBulkDeactivateModal = false;
        $this->bulkSetStatus('inactive');
    }

    public function openCommunityServiceModal(int $scholarId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $term = AcademicTerm::active();
        if ($term === null) {
            $this->addError('communityService', 'No active academic term is configured.');

            return;
        }

        $scholar = $this->studentQuery()->findOrFail($scholarId);
        $assignment = CommunityServiceAssignment::query()
            ->where('student_id', $scholar->id)
            ->where('academic_term_id', $term->id)
            ->where('status', CommunityServiceAssignment::STATUS_ACTIVE)
            ->latest('id')
            ->first();

        $this->communityServiceStudentId = $scholar->id;
        $this->communityServiceStudentLabel = trim((string) $scholar->name).' · '.($scholar->user_code ?: 'No student ID');
        $this->communityServiceHours = $assignment === null ? '' : (string) $assignment->required_hours;
        $this->communityServiceReason = $assignment === null ? '' : (string) $assignment->reason;
        $this->resetValidation();
        $this->showOnlyModal('showCommunityServiceModal');
    }

    public function closeCommunityServiceModal(): void
    {
        $this->showCommunityServiceModal = false;
        $this->communityServiceStudentId = null;
        $this->communityServiceStudentLabel = '';
        $this->communityServiceHours = '';
        $this->communityServiceReason = '';
        $this->resetValidation();
    }

    public function saveCommunityService(CommunityServiceService $communityServiceService): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $validated = $this->validate([
            'communityServiceHours' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'communityServiceReason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $term = AcademicTerm::active();
        $student = $this->communityServiceStudentId === null
            ? null
            : $this->studentQuery()->findOrFail($this->communityServiceStudentId);

        if ($term === null || $student === null) {
            $this->addError('communityService', 'Select an active scholar and academic term before assigning Community Service.');

            return;
        }

        $communityServiceService->assign(
            $student,
            $term,
            (float) $validated['communityServiceHours'],
            $validated['communityServiceReason'],
            auth()->user(),
        );

        $this->closeCommunityServiceModal();
        $this->dispatch('toast', message: 'Community Service assigned to the scholar.', type: 'success');
    }

    public function openBulkCommunityServiceModal(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        if ($this->selectedScholarIds === []) {
            $this->addError('bulk', 'Select at least one scholar.');

            return;
        }

        if (AcademicTerm::active() === null) {
            $this->addError('bulk', 'No active academic term is configured.');

            return;
        }

        $this->bulkCommunityServiceHours = '';
        $this->bulkCommunityServiceReason = '';
        $this->resetValidation(['bulk', 'bulkCommunityServiceHours', 'bulkCommunityServiceReason']);
        $this->showOnlyModal('showBulkCommunityServiceModal');
    }

    public function closeBulkCommunityServiceModal(): void
    {
        $this->showBulkCommunityServiceModal = false;
        $this->bulkCommunityServiceHours = '';
        $this->bulkCommunityServiceReason = '';
        $this->resetValidation();
    }

    public function saveBulkCommunityService(CommunityServiceService $communityServiceService): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $validated = $this->validate([
            'bulkCommunityServiceHours' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'bulkCommunityServiceReason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $term = AcademicTerm::active();
        if ($term === null) {
            $this->addError('bulk', 'No active academic term is configured.');

            return;
        }

        $ids = collect($this->selectedScholarIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $count = $communityServiceService->assignBulk(
            $ids,
            $term,
            (float) $validated['bulkCommunityServiceHours'],
            $validated['bulkCommunityServiceReason'],
            auth()->user(),
        );

        $this->closeBulkCommunityServiceModal();
        $this->clearSelection();
        $this->dispatch('toast', message: "Community Service assigned to {$count} scholar(s).", type: 'success');
    }

    public function openBulkTeamModal(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');
        if ($this->selectedScholarIds === []) {
            $this->addError('bulk', 'Select at least one scholar.');

            return;
        }
        $this->bulkTeamId = '';
        $this->resetValidation(['bulk', 'bulkTeamId']);
        $this->showOnlyModal('showBulkTeamModal');
    }

    public function cancelBulkTeam(): void
    {
        $this->showBulkTeamModal = false;
        $this->bulkTeamId = '';
    }

    public function confirmBulkTeam(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');
        $validated = $this->validate([
            'bulkTeamId' => ['required', 'integer', 'exists:teams,id'],
        ]);

        $team = Team::query()->findOrFail((int) $validated['bulkTeamId']);
        $ids = collect($this->selectedScholarIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $scholars = $this->studentQuery()->whereIn('id', $ids)->get();

        foreach ($scholars as $scholar) {
            TeamMembership::query()->firstOrCreate(
                ['team_id' => $team->id, 'user_id' => $scholar->id],
                ['role' => TeamRole::Member->value],
            );
            $scholar->update(['current_team_id' => $team->id]);
        }

        $count = $scholars->count();
        app(SecurityAuditService::class)->record(
            'scholarship',
            'scholars_bulk_team_assigned',
            auth()->user(),
            $team,
            ['count' => $count, 'team_name' => $team->name],
        );

        $this->cancelBulkTeam();
        $this->clearSelection();
        $this->dispatch('toast', message: "{$count} scholar(s) assigned to {$team->name}.", type: 'success');
    }

    public function openBulkEnrollModal(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');
        if ($this->selectedScholarIds === []) {
            $this->addError('bulk', 'Select at least one scholar.');

            return;
        }
        if (! AcademicTerm::query()->where('is_active', true)->exists()) {
            $this->addError('bulk', 'No active academic term is configured.');

            return;
        }
        $this->resetValidation('bulk');
        $this->showOnlyModal('showBulkEnrollModal');
    }

    public function cancelBulkEnroll(): void
    {
        $this->showBulkEnrollModal = false;
    }

    public function confirmBulkEnroll(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');
        $activeTerm = AcademicTerm::query()->where('is_active', true)->first();
        if ($activeTerm === null) {
            $this->addError('bulk', 'No active academic term is configured.');
            $this->showBulkEnrollModal = false;

            return;
        }

        $ids = collect($this->selectedScholarIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $scholars = $this->studentQuery()->whereIn('id', $ids)->get();

        foreach ($scholars as $scholar) {
            $scholar->academicTerms()->syncWithoutDetaching([$activeTerm->id]);
            if ($scholar->added_academic_term_id === null) {
                $scholar->update(['added_academic_term_id' => $activeTerm->id]);
            }
        }

        $count = $scholars->count();
        app(SecurityAuditService::class)->record(
            'scholarship',
            'scholars_bulk_enrolled_term',
            auth()->user(),
            $activeTerm,
            ['count' => $count, 'academic_term_id' => $activeTerm->id],
        );

        $this->showBulkEnrollModal = false;
        $this->clearSelection();
        $this->dispatch('toast', message: "{$count} scholar(s) enrolled in {$activeTerm->label}.", type: 'success');
    }

    public function openBulkUpdateModal(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        if ($this->selectedScholarIds === []) {
            $this->addError('bulk', 'Select at least one scholar.');

            return;
        }

        $this->reset(['bulkYearLevel', 'bulkDepartmentId', 'bulkScholarshipType', 'bulkScholarshipValue', 'bulkDutyType', 'bulkFaction']);
        $this->resetValidation('bulkUpdate');
        $this->showOnlyModal('showBulkUpdateModal');
    }

    public function cancelBulkUpdate(): void
    {
        $this->showBulkUpdateModal = false;
        $this->resetValidation('bulkUpdate');
    }

    public function confirmBulkUpdate(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $ids = collect($this->selectedScholarIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->addError('bulkUpdate', 'Select at least one scholar.');

            return;
        }

        $validated = $this->validate([
            'bulkYearLevel' => ['nullable', 'string', 'max:50'],
            'bulkDepartmentId' => ['nullable', 'integer', 'exists:departments,id'],
            'bulkScholarshipType' => ['nullable', 'string', 'max:100'],
            'bulkScholarshipValue' => ['nullable', 'string', 'max:100'],
            'bulkDutyType' => ['nullable', 'string', 'max:50'],
            'bulkFaction' => ['nullable', 'string', 'max:100'],
        ]);

        $updates = array_filter([
            'year_level' => trim((string) ($validated['bulkYearLevel'] ?? '')),
            'department_id' => filled($validated['bulkDepartmentId'] ?? null) ? (int) $validated['bulkDepartmentId'] : null,
            'scholarship_type' => trim((string) ($validated['bulkScholarshipType'] ?? '')),
            'scholarship_value' => trim((string) ($validated['bulkScholarshipValue'] ?? '')),
            'duty_type' => trim((string) ($validated['bulkDutyType'] ?? '')),
            'faction' => trim((string) ($validated['bulkFaction'] ?? '')),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        if ($updates === []) {
            $this->addError('bulkUpdate', 'Choose at least one field to update.');

            return;
        }

        $scholars = $this->studentQuery()->whereIn('id', $ids)->get();
        foreach ($scholars as $scholar) {
            $scholar->update($updates);
            app(SecurityAuditService::class)->record(
                'scholarship',
                'scholar_bulk_fields_updated',
                auth()->user(),
                $scholar,
                $updates,
            );
        }

        $count = $scholars->count();
        $this->showBulkUpdateModal = false;
        $this->selectedScholarIds = [];
        $this->selectPage = false;
        $this->resetValidation(['bulk', 'bulkUpdate']);
        $this->dispatch('toast', message: "Updated {$count} scholar(s).", type: 'success');
    }

    public function bulkSetStatus(string $status): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        if (! in_array($status, ['active', 'inactive'], true)) {
            return;
        }

        $ids = collect($this->selectedScholarIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->addError('bulk', 'Select at least one scholar.');

            return;
        }

        $scholars = $this->studentQuery()->whereIn('id', $ids)->get();
        if ($scholars->isEmpty()) {
            $this->addError('bulk', 'No matching scholars found.');

            return;
        }

        foreach ($scholars as $scholar) {
            $scholar->update(['status' => $status]);
            app(SecurityAuditService::class)->record(
                'scholarship',
                'scholar_bulk_status_updated',
                auth()->user(),
                $scholar,
                ['status' => $status],
            );
        }

        $count = $scholars->count();
        $this->selectedScholarIds = [];
        $this->selectPage = false;
        $this->resetValidation('bulk');
        $this->dispatch('toast', message: "{$count} scholar(s) marked {$status}.", type: 'success');
    }

    public function exportSelected(): StreamedResponse
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');

        $ids = collect($this->selectedScholarIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $scholars = $this->studentQuery()
            ->when($ids !== [], fn (Builder $q): Builder => $q->whereIn('id', $ids))
            ->orderBy('name')
            ->get([
                'user_code', 'name', 'email', 'department_id', 'course_program', 'year_level',
                'faction', 'status', 'scholarship_type', 'scholarship_value', 'duty_type',
            ])
            ->load('department:id,name');

        return response()->streamDownload(function () use ($scholars): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Student ID', 'Scholar', 'Email', 'Department', 'Course', 'Year Level', 'Faction', 'Status', 'Scholarship Type', 'Scholarship Value', 'Duty Type']);

            foreach ($scholars as $scholar) {
                fputcsv($stream, array_map($this->safeCsvCell(...), [
                    $scholar->user_code,
                    $scholar->name,
                    $scholar->email,
                    $scholar->department?->name,
                    $scholar->course_program,
                    $scholar->year_level,
                    $scholar->faction,
                    $scholar->status,
                    $scholar->scholarship_type,
                    $scholar->scholarship_value,
                    $scholar->duty_type,
                ]));
            }

            fclose($stream);
        }, 'scholars-selected.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function export(): StreamedResponse
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');
        $scholars = $this->filteredStudentQuery()->orderBy('name')->get([
            'user_code', 'name', 'email', 'department_id', 'course_program', 'year_level',
            'faction', 'status', 'scholarship_type', 'scholarship_value', 'duty_type',
        ])->load('department:id,name');

        return response()->streamDownload(function () use ($scholars): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Student ID', 'Scholar', 'Email', 'Department', 'Course', 'Year Level', 'Faction', 'Status', 'Scholarship Type', 'Scholarship Value', 'Duty Type']);

            foreach ($scholars as $scholar) {
                fputcsv($stream, array_map($this->safeCsvCell(...), [
                    $scholar->user_code,
                    $scholar->name,
                    $scholar->email,
                    $scholar->department?->name,
                    $scholar->course_program,
                    $scholar->year_level,
                    $scholar->faction,
                    $scholar->status,
                    $scholar->scholarship_type,
                    $scholar->scholarship_value,
                    $scholar->duty_type,
                ]));
            }

            fclose($stream);
        }, 'scholars.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function openEditModal(int $scholarId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $scholar = $this->studentQuery()->findOrFail($scholarId);

        $this->editingScholarId = $scholar->id;
        $this->studentId = (string) ($scholar->user_code ?? '');
        $this->studentIdRequired = filled($scholar->user_code);
        [$firstName, $middleName, $lastName] = $this->scholarNameParts($scholar);
        $this->firstName = $firstName;
        $this->middleName = $middleName;
        $this->lastName = $lastName;
        $this->email = (string) ($scholar->email ?? '');
        $this->yearLevel = (string) ($scholar->year_level ?? '');
        $this->courseProgram = (string) ($scholar->course_program ?: $scholar->department?->name ?? '');
        $this->gender = (string) ($scholar->gender ?? '');
        $this->faction = (string) ($scholar->faction ?? '');
        $this->scholarshipValue = (string) ($scholar->scholarship_value ?? '');
        $this->scholarshipType = (string) ($scholar->scholarship_type ?? '');
        $this->dutyType = (string) ($scholar->duty_type ?? '');
        $this->contactNo = (string) ($scholar->contact_no ?? '');
        $this->address = (string) ($scholar->address ?? '');
        $this->church = (string) ($scholar->church ?? '');
        $this->fellowship = (string) ($scholar->fellowship ?? '');
        $this->caregroup = (string) ($scholar->caregroup ?? '');
        $this->status = (string) ($scholar->status ?? 'active');
        $this->showEditModal = true;
    }

    public function openViewScholarModal(int $scholarId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');

        $this->viewingScholarId = $this->studentQuery()->findOrFail($scholarId)->id;
        $this->showOnlyModal('showViewScholarModal');
    }

    public function closeViewScholarModal(): void
    {
        $this->showViewScholarModal = false;
        $this->viewingScholarId = null;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingScholarId = null;
        $this->studentIdRequired = false;
        $this->studentId = '';
        $this->firstName = '';
        $this->middleName = '';
        $this->lastName = '';
        $this->email = '';
        $this->yearLevel = '';
        $this->courseProgram = '';
        $this->gender = '';
        $this->faction = '';
        $this->scholarshipValue = '';
        $this->scholarshipType = '';
        $this->dutyType = '';
        $this->contactNo = '';
        $this->address = '';
        $this->church = '';
        $this->fellowship = '';
        $this->caregroup = '';
        $this->status = 'active';
        $this->resetValidation();
    }

    public function openAttendanceOverrideModal(int $scholarId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $scholar = $this->studentQuery()->findOrFail($scholarId);
        $timezone = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $today = now($timezone)->toDateString();

        $this->overrideStudentId = $scholar->id;
        $this->overrideLogDate = $today;
        $this->loadAttendanceOverrideForSelectedDate();
        $this->overrideReason = '';
        $this->showOnlyModal('showAttendanceOverrideModal');
    }

    public function updatedOverrideLogDate(): void
    {
        if ($this->overrideStudentId !== null && $this->overrideLogDate !== '') {
            $this->loadAttendanceOverrideForSelectedDate();
        }
    }

    public function closeAttendanceOverrideModal(): void
    {
        $this->showAttendanceOverrideModal = false;
        $this->overrideStudentId = null;
        $this->overrideLogDate = '';
        $this->overrideTimeIn = '';
        $this->overrideTimeOut = '';
        $this->overrideReason = '';
        $this->resetValidation();
    }

    public function saveAttendanceOverride(AttendanceOverrideService $attendanceOverrideService): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        if ($this->overrideStudentId === null) {
            throw ValidationException::withMessages([
                'overrideStudentId' => 'Select a student before correcting attendance.',
            ]);
        }

        $validated = $this->validate([
            'overrideLogDate' => ['required', 'date_format:Y-m-d'],
            'overrideTimeIn' => ['required', 'date_format:H:i'],
            'overrideTimeOut' => ['nullable', 'date_format:H:i'],
            'overrideReason' => ['required', 'string', 'max:255'],
        ]);

        $student = $this->studentQuery()->findOrFail($this->overrideStudentId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        try {
            $attendanceOverrideService->save($student, $actor, [
                'log_date' => $validated['overrideLogDate'],
                'time_in' => $validated['overrideTimeIn'],
                'time_out' => $validated['overrideTimeOut'] ?? null,
                'reason' => $validated['overrideReason'],
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $property = match ($field) {
                    'time_out' => 'overrideTimeOut',
                    default => 'overrideReason',
                };
                $this->addError($property, (string) ($messages[0] ?? 'Invalid attendance override.'));
            }

            return;
        } catch (RuntimeException $exception) {
            $this->addError('overrideLogDate', $exception->getMessage());

            return;
        }

        $this->closeAttendanceOverrideModal();
        $this->dispatch('toast', message: 'Attendance correction saved.', type: 'success');
    }

    public function confirmResetScholarPassword(int $scholarId): void
    {
        $this->ensureSuperAdminAccess();
        $this->studentQuery()->findOrFail($scholarId);
        $this->pendingResetScholarPasswordId = $scholarId;
        $this->showOnlyModal('showResetScholarPasswordModal');
    }

    public function cancelResetScholarPassword(): void
    {
        $this->showResetScholarPasswordModal = false;
        $this->pendingResetScholarPasswordId = null;
    }

    public function proceedResetScholarPassword(UserPasswordResetService $passwordResetService): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingResetScholarPasswordId === null) {
            $this->cancelResetScholarPassword();

            return;
        }

        $scholar = $this->studentQuery()->findOrFail($this->pendingResetScholarPasswordId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $temporaryPassword = $passwordResetService->reset($scholar, $actor);

        $this->cancelResetScholarPassword();
        $this->revealGeneratedPassword($temporaryPassword);
    }

    public function saveScholar(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        if ($this->editingScholarId === null) {
            throw ValidationException::withMessages([
                'editingScholarId' => 'Select a scholar before saving.',
            ]);
        }

        $scholar = $this->studentQuery()->findOrFail($this->editingScholarId);
        $editDropdownOptions = $this->scholarEditDropdownOptions(
            app(DepartmentDirectory::class)->departments()
        );

        $validated = $this->validate([
            'studentId' => [
                filled($scholar->user_code) ? 'required' : 'nullable',
                'string',
                'max:255',
                Rule::unique('users', 'user_code')->ignore($this->editingScholarId),
            ],
            'firstName' => ['required', 'string', 'max:255'],
            'middleName' => ['nullable', 'string', 'max:255'],
            'lastName' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingScholarId),
            ],
            'yearLevel' => ['nullable', 'string', 'max:20', Rule::in(['', ...$editDropdownOptions['yearLevel']])],
            'courseProgram' => ['nullable', 'string', 'max:100', Rule::in(['', ...$editDropdownOptions['courseProgram']])],
            'gender' => ['nullable', 'string', 'max:50', Rule::in(['', ...$editDropdownOptions['gender']])],
            'faction' => ['nullable', 'string', 'max:100', Rule::in(['', ...$editDropdownOptions['faction']])],
            'scholarshipValue' => ['nullable', 'string', 'max:50', Rule::in(['', ...$editDropdownOptions['scholarshipValue']])],
            'scholarshipType' => ['nullable', 'string', 'max:100', Rule::in(['', ...$editDropdownOptions['scholarshipType']])],
            'dutyType' => ['nullable', 'string', 'max:100', Rule::in(['', ...$editDropdownOptions['dutyType']])],
            'contactNo' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:2000'],
            'church' => ['nullable', 'string', 'max:100', Rule::in(['', ...$editDropdownOptions['church']])],
            'fellowship' => ['nullable', 'string', 'max:100'],
            'caregroup' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $scholar->update([
            'user_code' => $this->nullableInput($validated['studentId']),
            'first_name' => trim($validated['firstName']),
            'middle_name' => $this->nullableInput($validated['middleName']),
            'last_name' => $this->nullableInput($validated['lastName']),
            'email' => $this->nullableInput($validated['email']),
            'year_level' => $this->nullableInput($validated['yearLevel']),
            'course_program' => $this->nullableInput($validated['courseProgram']),
            'gender' => $this->nullableInput($validated['gender']),
            'faction' => $this->nullableInput($validated['faction']),
            'scholarship_value' => $this->nullableInput($validated['scholarshipValue']),
            'scholarship_type' => $this->nullableInput($validated['scholarshipType']),
            'duty_type' => $this->nullableInput($validated['dutyType']),
            'contact_no' => $this->nullableInput($validated['contactNo']),
            'address' => $this->nullableInput($validated['address']),
            'church' => $this->nullableInput($validated['church']),
            'fellowship' => $this->nullableInput($validated['fellowship']),
            'caregroup' => $this->nullableInput($validated['caregroup']),
            'status' => $validated['status'],
        ]);

        app(SecurityAuditService::class)->record(
            'scholarship',
            'scholar_updated',
            auth()->user(),
            $scholar,
            $scholar->only([
                'user_code',
                'name',
                'email',
                'year_level',
                'course_program',
                'gender',
                'faction',
                'scholarship_value',
                'scholarship_type',
                'duty_type',
                'contact_no',
                'address',
                'church',
                'fellowship',
                'caregroup',
                'status',
            ]),
        );

        $this->closeEditModal();
        $this->dispatch('toast', message: 'Scholar record updated.', type: 'success');
    }

    public function render(): View
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');
        $departmentOptions = app(DepartmentDirectory::class)->departments();
        $scholarEditOptions = $this->scholarEditDropdownOptions($departmentOptions);

        return view('livewire.scholarship-scholars', [
            'scholars' => $this->filteredStudentQuery()->orderBy('name')->paginate($this->perPage),
            'scholarStats' => [
                'total' => $this->studentQuery()->count(),
                'active' => $this->studentQuery()->where('status', 'active')->count(),
                'inactive' => $this->studentQuery()->where('status', 'inactive')->count(),
            ],
            'yearLevelOptions' => collect($scholarEditOptions['yearLevel']),
            'factionOptions' => collect($scholarEditOptions['faction']),
            'courseProgramOptions' => $scholarEditOptions['courseProgram'],
            'genderOptions' => $scholarEditOptions['gender'],
            'scholarshipValueOptions' => $scholarEditOptions['scholarshipValue'],
            'scholarshipTypeOptions' => $scholarEditOptions['scholarshipType'],
            'dutyTypeOptions' => $scholarEditOptions['dutyType'],
            'churchOptions' => $scholarEditOptions['church'],
            'departmentOptions' => $departmentOptions,
            'teamOptions' => $this->showBulkTeamModal
                ? Team::query()->where('slug', '!=', Team::SUPER_ADMIN_TEAM_SLUG)->orderBy('name')->get(['id', 'name'])
                : collect(),
            'activeTermLabel' => AcademicTerm::query()->where('is_active', true)->first()?->label ?? 'Current Active Term',
            'viewingScholar' => $this->viewingScholarId === null
                ? null
                : $this->studentQuery()
                    ->with([
                        'addedAcademicTerm:id,academic_year_start,academic_year_end,semester',
                        'gratisHours' => fn ($query) => $query->with('academicTerm:id,academic_year_start,academic_year_end,semester')->latest('id')->limit(20),
                        'fellowshipAttendances' => fn ($query) => $query->with('fellowshipSchedule:id,title,scheduled_date')->latest('id')->limit(20),
                        'caregroupAttendances' => fn ($query) => $query->with('academicTerm:id,academic_year_start,academic_year_end,semester')->latest('id')->limit(20),
                        'devotionNotebooks' => fn ($query) => $query->with('academicTerm:id,academic_year_start,academic_year_end,semester')->latest('id')->limit(24),
                        'gradeSlipSubmissions' => fn ($query) => $query->with('academicTerm:id,academic_year_start,academic_year_end,semester')->latest('id')->limit(10),
                        'updatingApplications' => fn ($query) => $query->with(['academicTerm:id,academic_year_start,academic_year_end,semester', 'scholarshipRuleSet:id,version'])->latest('id')->limit(10),
                        'renewalRequests' => fn ($query) => $query->with(['academicTerm:id,academic_year_start,academic_year_end,semester', 'scholarshipRuleSet:id,version', 'scholarshipVoucher', 'renewalDocuments'])->latest('id')->limit(10),
                    ])
                    ->find($this->viewingScholarId),
        ]);
    }

    private function filteredStudentQuery(): Builder
    {
        return $this->studentQuery()
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $searchQuery): void {
                    $searchQuery
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->yearLevelFilter !== 'all', fn (Builder $query): Builder => $query->where('year_level', $this->yearLevelFilter))
            ->when($this->factionFilter !== 'all', fn (Builder $query): Builder => $query->where('faction', $this->factionFilter))
            ->when($this->departmentFilter !== 'all', fn (Builder $query): Builder => $query->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $this->departmentFilter)))
            ->when($this->statusFilter !== 'all', fn (Builder $query): Builder => $query->where('status', $this->statusFilter));
    }

    private function studentQuery(): Builder
    {
        return User::query()
            ->visibleTo(auth()->user())
            ->with('department:id,name')
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'student'));
    }

    /** @return array<string, array<int, string>> */
    private function scholarEditDropdownOptions(Collection $departments): array
    {
        $students = $this->studentQuery()->get([
            'department_id',
            'course_program',
            'year_level',
            'gender',
            'faction',
            'scholarship_value',
            'scholarship_type',
            'duty_type',
            'church',
        ]);
        $valuesFor = static fn (string $column): array => $students
            ->pluck($column)
            ->filter(fn ($value): bool => filled($value) && trim((string) $value) !== '')
            ->map(fn ($value): string => (string) $value)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'courseProgram' => collect($valuesFor('course_program'))
                ->merge($departments->pluck('name')->map(fn ($value): string => (string) $value))
                ->unique()
                ->sort()
                ->values()
                ->all(),
            'yearLevel' => $valuesFor('year_level'),
            'gender' => $valuesFor('gender'),
            'faction' => $valuesFor('faction'),
            'scholarshipValue' => $valuesFor('scholarship_value'),
            'scholarshipType' => $valuesFor('scholarship_type'),
            'dutyType' => $valuesFor('duty_type'),
            'church' => $valuesFor('church'),
        ];
    }

    private function nullableInput(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function safeCsvCell(mixed $value): string
    {
        $value = trim((string) ($value ?? ''));

        return preg_match('/^[=+@\-]/', $value) === 1 ? "'".$value : $value;
    }

    private function loadAttendanceOverrideForSelectedDate(): void
    {
        $this->overrideTimeIn = '';
        $this->overrideTimeOut = '';

        $academicTermId = AcademicTerm::activeId();

        if ($academicTermId === null || $this->overrideStudentId === null) {
            return;
        }

        $attendanceLog = AttendanceLog::query()
            ->where('user_id', $this->overrideStudentId)
            ->where('academic_term_id', $academicTermId)
            ->whereDate('log_date', $this->overrideLogDate)
            ->first();

        if ($attendanceLog === null) {
            return;
        }

        $timezone = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $this->overrideTimeIn = $attendanceLog->time_in?->setTimezone($timezone)->format('H:i') ?? '';
        $this->overrideTimeOut = $attendanceLog->time_out?->setTimezone($timezone)->format('H:i') ?? '';
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function scholarNameParts(User $scholar): array
    {
        $firstName = trim((string) ($scholar->first_name ?? ''));
        $middleName = trim((string) ($scholar->middle_name ?? ''));
        $lastName = trim((string) ($scholar->last_name ?? ''));

        if ($firstName !== '' || $middleName !== '' || $lastName !== '') {
            return [$firstName, $middleName, $lastName];
        }

        $parts = preg_split('/\s+/', trim((string) ($scholar->name ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return ['', '', ''];
        }

        if (count($parts) === 1) {
            return [$parts[0], '', ''];
        }

        $firstName = array_shift($parts) ?? '';
        $lastName = array_pop($parts) ?? '';

        return [$firstName, implode(' ', $parts), $lastName];
    }
}
