<?php

namespace App\Livewire;

use App\Actions\Teams\CreateTeam;
use App\Enums\TeamRole;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Services\ImportTemplateService;
use App\Services\SecurityAuditService;
use App\Services\TeamRosterImportService;
use App\Support\CsvSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Teams')]
class Teams extends Component
{
    use HandlesFilterDropdowns;
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $typeFilter = 'all';

    public string $membershipFilter = 'all';

    public string $ownerFilter = 'all';

    public int $perPage = 10;

    public bool $showTeamModal = false;

    public bool $showTeamImportModal = false;

    public bool $showMembersModal = false;

    public bool $isEditing = false;

    public ?int $editingTeamId = null;

    public string $teamName = '';

    public mixed $teamLogo = null;

    public ?string $existingTeamLogoUrl = null;

    public bool $removeTeamLogo = false;

    public string $teamLeaderId = '';

    public ?int $selectedTeamId = null;

    public bool $selectPage = false;

    /** @var array<int, int> */
    public array $selectedTeamIds = [];

    public bool $showDeleteSelectedTeamsModal = false;

    public string $memberId = '';

    public string $memberRole = TeamRole::Member->value;

    public string $memberSearch = '';

    public string $memberRoleFilter = 'all';

    public mixed $teamImportFile = null;

    public string $teamImportMessage = '';

    /** @var array<int, string> */
    public array $teamImportErrors = [];

    public function mount(): void
    {
        $this->ensureAccess();
    }

    public function render(): View
    {
        $selectedTeam = $this->selectedTeam();
        $memberSearch = trim($this->memberSearch);
        $teamMembersQuery = $selectedTeam?->members()
            ->visibleTo(auth()->user())
            ->with('department:id,name')
            ->when($memberSearch !== '', function ($query) use ($memberSearch): void {
                $search = '%'.$memberSearch.'%';
                $query->where(function (Builder $memberQuery) use ($search): void {
                    $memberQuery->where('users.name', 'like', $search)
                        ->orWhere('users.user_code', 'like', $search)
                        ->orWhere('users.email', 'like', $search);
                });
            })
            ->when(
                $this->memberRoleFilter !== 'all',
                fn (Builder $query) => $query->where('team_members.role', $this->memberRoleFilter),
            )
            ->orderBy('users.name')
            ->orderBy('users.id');

        $teamMembers = $teamMembersQuery?->paginate(
            5,
            ['users.id', 'users.name', 'users.email', 'users.user_code', 'users.department_id'],
            pageName: 'teamMembersPage',
        );

        $availableMembers = $selectedTeam !== null
            && $this->memberId === ''
            && mb_strlen($memberSearch) >= 2
                ? User::query()
                    ->where('status', 'active')
                    ->visibleTo(auth()->user())
                    ->whereDoesntHave('teams', fn (Builder $teamQuery): Builder => $teamQuery->whereKey($selectedTeam->id))
                    ->where(function (Builder $query) use ($memberSearch): void {
                        $search = '%'.$memberSearch.'%';
                        $query->where('name', 'like', $search)
                            ->orWhere('user_code', 'like', $search)
                            ->orWhere('email', 'like', $search);
                    })
                    ->orderBy('name')
                    ->limit(10)
                    ->get(['id', 'name', 'email', 'user_code'])
                : collect();

        $selectedMember = $selectedTeam !== null && $this->memberId !== ''
            ? User::query()
                ->where('status', 'active')
                ->visibleTo(auth()->user())
                ->find((int) $this->memberId)
            : null;

        return view('livewire.teams', [
            'teams' => $this->teamsQuery()->paginate($this->perPage),
            'selectedTeam' => $selectedTeam,
            'teamMembers' => $teamMembers,
            'availableMembers' => $availableMembers,
            'selectedMember' => $selectedMember,
            'selectedTeamMemberCount' => $selectedTeam?->members()->visibleTo(auth()->user())->count() ?? 0,
            'selectedTeamAdminCount' => $selectedTeam?->members()->visibleTo(auth()->user())->whereIn('team_members.role', [TeamRole::Owner->value, TeamRole::Admin->value])->count() ?? 0,
            'selectedTeamRegularCount' => $selectedTeam?->members()->visibleTo(auth()->user())->where('team_members.role', TeamRole::Member->value)->count() ?? 0,
            'memberRoles' => TeamRole::assignable(),
            'teamStats' => [
                ['label' => 'Total Teams', 'value' => $this->visibleTeamsQuery()->count(), 'icon' => 'user-group', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                ['label' => 'Teams With Members', 'value' => $this->visibleTeamsQuery()->has('members')->count(), 'icon' => 'lock-open', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                ['label' => 'Empty Teams', 'value' => $this->visibleTeamsQuery()->doesntHave('members')->count(), 'icon' => 'pause-circle', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
                ['label' => 'Unique Members', 'value' => TeamMembership::query()
                    ->whereIn('team_id', $this->visibleTeamsQuery()->select('id'))
                    ->distinct()
                    ->count('user_id'), 'icon' => 'users', 'iconClass' => 'bg-red-500/15 text-red-600 dark:text-red-400'],
            ],
            'leaderOptions' => $this->showTeamModal
                ? User::query()
                    ->where('status', 'active')
                    ->whereHas('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', 'admin'))
                    ->whereIn('scholarship_position', ['scholar_head', 'assistant', 'scholar_assistant'])
                    ->visibleTo(auth()->user())
                    ->orderBy('name')
                    ->get(['id', 'name', 'user_code', 'email', 'scholarship_position'])
                : collect(),
            'userTeamIds' => $this->visibleUserTeams()->pluck('teams.id')->map(fn (mixed $id): int => (int) $id)->all(),
        ]);
    }

    public function updatedSearch(): void
    {
        $this->selectedTeamIds = [];
        $this->selectPage = false;
        $this->resetPage();
    }

    public function clearSelection(): void
    {
        $this->selectedTeamIds = [];
        $this->selectPage = false;
    }

    public function updatedSelectPage(bool $selected): void
    {
        if (! $selected) {
            $this->selectedTeamIds = [];

            return;
        }

        $this->selectedTeamIds = $this->teamsQuery()
            ->paginate($this->perPage)
            ->getCollection()
            ->reject(fn (Team $team): bool => $team->slug === Team::SUPER_ADMIN_TEAM_SLUG)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function confirmDeleteSelectedTeams(): void
    {
        $this->ensureAccess();

        if ($this->selectedTeamIds === []) {
            $this->addError('bulk', 'Select at least one team to delete.');

            return;
        }

        $this->showDeleteSelectedTeamsModal = true;
    }

    public function cancelDeleteSelectedTeams(): void
    {
        $this->showDeleteSelectedTeamsModal = false;
    }

    public bool $showDeleteTeamModal = false;

    public ?int $pendingDeleteTeamId = null;

    public string $pendingDeleteTeamName = '';

    public bool $showRemoveMemberModal = false;

    public ?int $pendingRemoveMemberId = null;

    public string $pendingRemoveMemberName = '';

    public function confirmDeleteTeam(int $teamId): void
    {
        $this->ensureAccess();
        $team = Team::query()->findOrFail($teamId);
        $this->ensureVisibleTeam($team);
        if ($team->slug === Team::SUPER_ADMIN_TEAM_SLUG) {
            $this->dispatch('toast', message: 'System teams cannot be deleted.', type: 'error');

            return;
        }

        $this->pendingDeleteTeamId = $team->id;
        $this->pendingDeleteTeamName = (string) $team->name;
        $this->showDeleteTeamModal = true;
    }

    public function cancelDeleteTeam(): void
    {
        $this->showDeleteTeamModal = false;
        $this->pendingDeleteTeamId = null;
        $this->pendingDeleteTeamName = '';
    }

    public function proceedDeleteTeam(): void
    {
        if ($this->pendingDeleteTeamId !== null) {
            $this->selectedTeamIds = [$this->pendingDeleteTeamId];
            $this->proceedDeleteSelectedTeams();
        }

        $this->cancelDeleteTeam();
    }

    public function confirmRemoveMember(int $userId): void
    {
        $this->ensureAccess();
        $this->selectedTeamOrFail();
        $member = User::query()->visibleTo(auth()->user())->findOrFail($userId);
        $this->pendingRemoveMemberId = $member->id;
        $this->pendingRemoveMemberName = (string) $member->name;
        $this->showRemoveMemberModal = true;
    }

    public function cancelRemoveMember(): void
    {
        $this->showRemoveMemberModal = false;
        $this->pendingRemoveMemberId = null;
        $this->pendingRemoveMemberName = '';
    }

    public function proceedRemoveMember(): void
    {
        if ($this->pendingRemoveMemberId !== null) {
            $this->removeMember($this->pendingRemoveMemberId);
        }

        $this->cancelRemoveMember();
    }

    public function proceedDeleteSelectedTeams(): void
    {
        $this->ensureAccess();

        $ids = collect($this->selectedTeamIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $teams = Team::query()
            ->whereIn('id', $ids)
            ->where('slug', '!=', Team::SUPER_ADMIN_TEAM_SLUG)
            ->get();

        $deleted = 0;
        foreach ($teams as $team) {
            $this->ensureVisibleTeam($team);
            $team->delete();
            $deleted++;
        }

        $this->cancelDeleteSelectedTeams();
        $this->selectedTeamIds = [];
        $this->selectPage = false;
        $this->resetPage();
        $this->dispatch('toast', message: "{$deleted} team(s) deleted.", type: 'success');
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedMembershipFilter(): void
    {
        $this->resetPage();
    }

    public function updatedOwnerFilter(): void
    {
        $this->resetPage();
    }

    public function updatedMemberSearch(): void
    {
        $this->memberId = '';
        $this->resetPage('teamMembersPage');
        $this->resetValidation('memberId');
    }

    public function updatedMemberRoleFilter(): void
    {
        $this->resetPage('teamMembersPage');
    }

    protected function filterDropdownProperties(): array
    {
        return ['typeFilter', 'membershipFilter', 'ownerFilter'];
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->typeFilter = 'all';
        $this->membershipFilter = 'all';
        $this->ownerFilter = 'all';
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->ensureAccess();
        $this->resetTeamForm();
        $this->showTeamModal = true;
    }

    public function openTeamImportModal(): void
    {
        $this->ensureAccess();
        $this->teamImportFile = null;
        $this->teamImportMessage = '';
        $this->teamImportErrors = [];
        $this->resetValidation();
        $this->showTeamImportModal = true;
    }

    public function closeTeamImportModal(): void
    {
        $this->ensureAccess();
        $this->showTeamImportModal = false;
        $this->teamImportFile = null;
        $this->resetValidation();
    }

    public function downloadTeamImportTemplate(): BinaryFileResponse
    {
        $this->ensureAccess();

        return app(ImportTemplateService::class)->downloadExcelTemplate('team-list-template', 'team');
    }

    public function processTeamImport(): void
    {
        $this->ensureAccess();

        $validated = $this->validate([
            'teamImportFile' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:20480'],
        ]);

        /** @var UploadedFile $file */
        $file = $validated['teamImportFile'];

        try {
            $summary = app(TeamRosterImportService::class)->import($file, auth()->user());
        } catch (\RuntimeException|SpreadsheetReaderException $exception) {
            throw ValidationException::withMessages([
                'teamImportFile' => $exception->getMessage(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'teamImportFile' => 'An unexpected error occurred during import. Please check the file and try again.',
            ]);
        }

        $this->teamImportErrors = $summary['errors'];
        $this->teamImportMessage = sprintf(
            '%d team%s created, %d student%s connected, %d duplicate%s skipped, %d row%s failed.',
            $summary['teams_created'],
            $summary['teams_created'] === 1 ? '' : 's',
            $summary['connected'],
            $summary['connected'] === 1 ? '' : 's',
            $summary['skipped'],
            $summary['skipped'] === 1 ? '' : 's',
            $summary['failed'],
            $summary['failed'] === 1 ? '' : 's',
        );

        $this->closeTeamImportModal();
        $this->resetPage();
        $this->resetPage('teamMembersPage');
        $this->dispatch('toast', message: 'Team roster import completed.', type: 'success');
    }

    public function openEditModal(int $teamId): void
    {
        $this->ensureAccess();

        $team = Team::query()->findOrFail($teamId);
        $this->ensureVisibleTeam($team);

        $this->editingTeamId = $team->id;
        $this->teamName = $team->name;
        $this->teamLogo = null;
        $this->existingTeamLogoUrl = $team->logoUrl();
        $this->removeTeamLogo = false;
        $this->teamLeaderId = (string) ($team->owner()->value('users.id') ?? '');
        $this->isEditing = true;
        $this->showTeamModal = true;
    }

    public function clearTeamLogo(): void
    {
        $this->teamLogo = null;
        $this->existingTeamLogoUrl = null;
        $this->removeTeamLogo = true;
    }

    public function closeTeamModal(): void
    {
        $this->ensureAccess();
        $this->showTeamModal = false;
        $this->resetValidation();
        $this->resetTeamForm();
    }

    public function createTeam(): void
    {
        $this->ensureAccess();
        $validated = $this->validate($this->teamRules());

        app(CreateTeam::class)->handle(auth()->user(), trim($validated['teamName']));

        $this->closeTeamModal();
        $this->resetPage();
        $this->dispatch('toast', message: 'Team created successfully.', type: 'success');
    }

    public function saveTeam(): void
    {
        $this->ensureAccess();
        $wasEditing = $this->isEditing;
        $validated = $this->validate([
            ...$this->teamRules(),
            'teamLogo' => ['nullable', 'image', 'max:2048'],
            'teamLeaderId' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $leader = filled($validated['teamLeaderId'] ?? null)
            ? User::query()
                ->where('status', 'active')
                ->whereHas('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', 'admin'))
                ->whereIn('scholarship_position', ['scholar_head', 'assistant', 'scholar_assistant'])
                ->visibleTo(auth()->user())
                ->findOrFail((int) $validated['teamLeaderId'])
            : null;

        if ($leader !== null) {
            $this->ensureVisibleTeamUser($leader);
        }

        if ($this->editingTeamId === null) {
            $owner = $leader ?? auth()->user();
            $team = app(CreateTeam::class)->handle($owner, trim($validated['teamName']));

            if ($this->teamLogo instanceof UploadedFile) {
                $team->update([
                    'logo_path' => $this->teamLogo->store('team-logos', 'public'),
                ]);
            }
        } else {
            $team = Team::query()->findOrFail($this->editingTeamId);
            $this->ensureVisibleTeam($team);

            $updates = ['name' => trim($validated['teamName'])];

            if ($this->teamLogo instanceof UploadedFile) {
                if (filled($team->logo_path)) {
                    Storage::disk('public')->delete($team->logo_path);
                }
                $updates['logo_path'] = $this->teamLogo->store('team-logos', 'public');
            } elseif ($this->removeTeamLogo && filled($team->logo_path)) {
                Storage::disk('public')->delete($team->logo_path);
                $updates['logo_path'] = null;
            }

            DB::transaction(function () use ($team, $updates, $leader): void {
                $team->update($updates);

                if ($leader !== null) {
                    $team->memberships()
                        ->where('role', TeamRole::Owner->value)
                        ->where('user_id', '!=', $leader->id)
                        ->update(['role' => TeamRole::Member->value]);

                    TeamMembership::query()->updateOrCreate(
                        ['team_id' => $team->id, 'user_id' => $leader->id],
                        ['role' => TeamRole::Owner->value],
                    );
                }
            });
        }

        $this->closeTeamModal();
        $this->resetPage();
        $this->dispatch('toast', message: $wasEditing ? 'Team updated successfully.' : 'Team created successfully.', type: 'success');
    }

    public function exportTeamMembers(): StreamedResponse
    {
        $this->ensureAccess();
        $team = $this->selectedTeamOrFail();
        $members = $team->members()
            ->visibleTo(auth()->user())
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'users.user_code', 'users.email']);

        $filename = str($team->slug ?: $team->name)->slug()->append('-members.csv')->toString();

        return response()->streamDownload(function () use ($members): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Name', 'User Code', 'Email', 'Role']);

            foreach ($members as $member) {
                $role = $member->pivot->role instanceof TeamRole
                    ? $member->pivot->role->value
                    : (string) $member->pivot->role;

                fputcsv($stream, CsvSanitizer::row([
                    $member->name,
                    $member->user_code,
                    $member->email,
                    $role === 'owner' ? 'Leader' : 'Member',
                ]));
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function manageMembers(int $teamId): void
    {
        $this->ensureAccess();
        $this->ensureVisibleTeam(Team::query()->findOrFail($teamId));

        $this->selectedTeamId = $teamId;
        $this->memberId = '';
        $this->memberRole = TeamRole::Member->value;
        $this->memberSearch = '';
        $this->memberRoleFilter = 'all';
        $this->showMembersModal = true;
        $this->resetPage('teamMembersPage');
        $this->resetValidation();
    }

    public function closeMembers(): void
    {
        $this->ensureAccess();
        $this->showMembersModal = false;
        $this->selectedTeamId = null;
        $this->memberId = '';
        $this->memberRole = TeamRole::Member->value;
        $this->memberSearch = '';
        $this->memberRoleFilter = 'all';
        $this->resetValidation();
    }

    public function selectMember(int $userId): void
    {
        $this->ensureAccess();
        $team = $this->selectedTeamOrFail();
        $member = User::query()
            ->where('status', 'active')
            ->visibleTo(auth()->user())
            ->findOrFail($userId);
        $this->ensureVisibleTeamUser($member);

        if ($team->members()->whereKey($member->id)->exists()) {
            $this->addError('memberId', 'That user is already on this team.');

            return;
        }

        $this->memberId = (string) $member->id;
        $this->memberSearch = '';
        $this->resetPage('teamMembersPage');
        $this->resetValidation('memberId');
    }

    public function addMember(): void
    {
        $this->ensureAccess();
        $team = $this->selectedTeamOrFail();
        $validated = $this->validate([
            'memberId' => ['required', 'integer', 'exists:users,id'],
            'memberRole' => ['required', Rule::enum(TeamRole::class)],
        ]);
        $memberRole = TeamRole::from($validated['memberRole']);

        if ($memberRole === TeamRole::Owner) {
            abort(422, 'The owner role is reserved for team creation.');
        }

        $member = User::query()
            ->whereKey((int) $validated['memberId'])
            ->where('status', 'active')
            ->first();

        if ($member === null) {
            $this->addError('memberId', 'Select an active user.');

            return;
        }

        $this->ensureVisibleTeamUser($member);

        if ($team->members()->whereKey($member->id)->exists()) {
            $this->addError('memberId', 'That user is already on this team.');

            return;
        }

        $team->members()->attach($member->id, ['role' => $memberRole->value]);

        if ($member->hasRole('student')) {
            $member->switchTeam($team);
        }

        $this->memberId = '';
        $this->memberSearch = '';
        $this->resetPage('teamMembersPage');
        app(SecurityAuditService::class)->record(
            'teams',
            'team_member_added',
            auth()->user(),
            $team,
            ['member_id' => $member->id, 'role' => $memberRole->value],
        );
        $this->dispatch('toast', message: 'Team member added.', type: 'success');
    }

    public function updateMemberRole(int $userId, string $role): void
    {
        $this->ensureAccess();
        $team = $this->selectedTeamOrFail();
        $teamRole = TeamRole::tryFrom($role);

        if ($teamRole === null || $teamRole === TeamRole::Owner) {
            abort(422, 'That team role cannot be assigned.');
        }

        $membership = $team->memberships()->where('user_id', $userId)->firstOrFail();
        $this->ensureVisibleTeamUser($membership->user);

        if ($membership->role === TeamRole::Owner) {
            abort(422, 'The team owner role cannot be changed.');
        }

        $membership->update(['role' => $teamRole->value]);
        $this->resetPage('teamMembersPage');
        $this->dispatch('toast', message: 'Team member role updated.', type: 'success');
    }

    public function removeMember(int $userId): void
    {
        $this->ensureAccess();
        $team = $this->selectedTeamOrFail();
        $membership = $team->memberships()->where('user_id', $userId)->firstOrFail();
        $this->ensureVisibleTeamUser($membership->user);

        if ($membership->role === TeamRole::Owner) {
            abort(422, 'The team owner cannot be removed.');
        }

        User::query()->whereKey($userId)->where('current_team_id', $team->id)->update([
            'current_team_id' => null,
        ]);
        $membership->delete();
        app(SecurityAuditService::class)->record(
            'teams',
            'team_member_removed',
            auth()->user(),
            $team,
            ['member_id' => $userId],
        );
        $this->resetPage('teamMembersPage');
        $this->dispatch('toast', message: 'Team member removed.', type: 'success');
    }

    public function switchTeam(int $teamId): void
    {
        $this->ensureAccess();
        $team = Team::query()->findOrFail($teamId);
        $this->ensureVisibleTeam($team);

        abort_unless(auth()->user()->switchTeam($team), 403);

        $this->dispatch('toast', message: 'Current team switched.', type: 'success');
    }

    /**
     * @return Builder<Team>
     */
    private function teamsQuery(): Builder
    {
        return $this->visibleTeamsQuery()
            ->with([
                'owner' => function (BelongsToMany $query): void {
                    $query->select('users.id', 'users.name', 'users.email');
                    $query->visibleTo(auth()->user());
                },
            ])
            ->withCount('members')
            ->when($this->search !== '', function (Builder $query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(function (Builder $teamQuery) use ($search): void {
                    $teamQuery->where('name', 'like', $search)
                        ->orWhere('slug', 'like', $search);
                });
            })
            ->when($this->typeFilter === 'personal', fn (Builder $query): Builder => $query->where('is_personal', true))
            ->when($this->typeFilter === 'shared', fn (Builder $query): Builder => $query->where('is_personal', false))
            ->when($this->membershipFilter === 'with-members', fn (Builder $query): Builder => $query->has('members'))
            ->when($this->membershipFilter === 'without-members', fn (Builder $query): Builder => $query->doesntHave('members'))
            ->when($this->ownerFilter === 'with-owner', fn (Builder $query): Builder => $query->whereHas('owner'))
            ->when($this->ownerFilter === 'without-owner', fn (Builder $query): Builder => $query->whereDoesntHave('owner'))
            ->orderBy('name');
    }

    private function selectedTeam(): ?Team
    {
        return $this->selectedTeamId === null
            ? null
            : $this->visibleTeamsQuery()
                ->with([
                    'owner' => function (BelongsToMany $query): void {
                        $query->visibleTo(auth()->user());
                    },
                ])
                ->find($this->selectedTeamId);
    }

    private function selectedTeamOrFail(): Team
    {
        $team = Team::query()->findOrFail($this->selectedTeamId);
        $this->ensureVisibleTeam($team);

        return $team;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function teamRules(): array
    {
        return [
            'teamName' => [
                'required',
                'string',
                'max:255',
                Rule::unique('teams', 'name')->ignore($this->editingTeamId),
            ],
        ];
    }

    private function ensureAccess(): void
    {
        abort_unless(auth()->user()?->can('teams.manage') ?? false, 403);
    }

    /**
     * @return Builder<Team>
     */
    private function visibleTeamsQuery(): Builder
    {
        return Team::query()->when(
            ! $this->canViewSuperAdminData(),
            fn (Builder $query): Builder => $query->where('slug', '!=', Team::SUPER_ADMIN_TEAM_SLUG),
        );
    }

    private function ensureVisibleTeam(Team $team): void
    {
        abort_unless($this->canViewSuperAdminData() || $team->slug !== Team::SUPER_ADMIN_TEAM_SLUG, 403);
    }

    private function visibleUserTeams(): BelongsToMany
    {
        $teams = auth()->user()->teams();

        if (! $this->canViewSuperAdminData()) {
            $teams->where('teams.slug', '!=', Team::SUPER_ADMIN_TEAM_SLUG);
        }

        return $teams;
    }

    private function canViewSuperAdminData(): bool
    {
        return auth()->user()?->hasRole('superadmin') ?? false;
    }

    private function ensureVisibleTeamUser(User $user): void
    {
        abort_unless($this->canViewSuperAdminData() || ! $user->hasRole('superadmin'), 403);
    }

    private function resetTeamForm(): void
    {
        $this->isEditing = false;
        $this->editingTeamId = null;
        $this->teamName = '';
        $this->teamLogo = null;
        $this->existingTeamLogoUrl = null;
        $this->removeTeamLogo = false;
        $this->teamLeaderId = '';
    }
}
