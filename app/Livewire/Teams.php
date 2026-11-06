<?php

namespace App\Livewire;

use App\Actions\Teams\CreateTeam;
use App\Enums\TeamRole;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Services\TeamRosterImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;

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

    public bool $isEditing = false;

    public ?int $editingTeamId = null;

    public string $teamName = '';

    public ?int $selectedTeamId = null;

    public string $memberId = '';

    public string $memberRole = TeamRole::Member->value;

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
        $teamMembersQuery = $selectedTeam?->members()->orderBy('name');

        if ($teamMembersQuery !== null && $this->isScholarshipStaff()) {
            $teamMembersQuery->whereDoesntHave(
                'roles',
                fn (Builder $query): Builder => $query
                    ->where('name', 'superadmin')
                    ->where('guard_name', 'web'),
            );
        }

        $teamMembers = $teamMembersQuery?->get()
            ->map(fn (User $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'role' => $member->pivot->role instanceof TeamRole
                    ? $member->pivot->role->value
                    : (string) $member->pivot->role,
            ])
            ->all() ?? [];

        $availableMembers = User::query()
            ->where('status', 'active')
            ->when(
                $selectedTeam,
                fn (Builder $query): Builder => $query->whereDoesntHave(
                    'teams',
                    fn (Builder $teamQuery): Builder => $teamQuery->whereKey($selectedTeam->id),
                ),
            )
            ->when(
                $this->isScholarshipStaff(),
                fn (Builder $query): Builder => $query->whereDoesntHave(
                    'roles',
                    fn (Builder $roleQuery): Builder => $roleQuery
                        ->where('name', 'superadmin')
                        ->where('guard_name', 'web'),
                ),
            )
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('livewire.teams', [
            'teams' => $this->teamsQuery()->paginate($this->perPage),
            'selectedTeam' => $selectedTeam,
            'teamMembers' => $teamMembers,
            'availableMembers' => $availableMembers,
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
            'userTeamIds' => $this->visibleUserTeams()->pluck('teams.id')->map(fn (mixed $id): int => (int) $id)->all(),
        ]);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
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
        $this->dispatch('toast', message: 'Team roster import completed.', type: 'success');
    }

    public function openEditModal(int $teamId): void
    {
        $this->ensureAccess();

        $team = Team::query()->findOrFail($teamId);
        $this->ensureVisibleTeam($team);

        $this->editingTeamId = $team->id;
        $this->teamName = $team->name;
        $this->isEditing = true;
        $this->showTeamModal = true;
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
        $validated = $this->validate($this->teamRules());

        if ($this->editingTeamId === null) {
            app(CreateTeam::class)->handle(auth()->user(), trim($validated['teamName']));
        } else {
            $team = Team::query()->findOrFail($this->editingTeamId);
            $this->ensureVisibleTeam($team);
            $team->update([
                'name' => trim($validated['teamName']),
            ]);
        }

        $this->closeTeamModal();
        $this->resetPage();
        $this->dispatch('toast', message: $wasEditing ? 'Team updated successfully.' : 'Team created successfully.', type: 'success');
    }

    public function manageMembers(int $teamId): void
    {
        $this->ensureAccess();
        $this->ensureVisibleTeam(Team::query()->findOrFail($teamId));

        $this->selectedTeamId = $teamId;
        $this->memberId = '';
        $this->memberRole = TeamRole::Member->value;
        $this->resetValidation();
    }

    public function closeMembers(): void
    {
        $this->ensureAccess();
        $this->selectedTeamId = null;
        $this->memberId = '';
        $this->resetValidation();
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
        $this->memberId = '';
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

                    if ($this->isScholarshipStaff()) {
                        $query->whereDoesntHave(
                            'roles',
                            fn (Builder $roleQuery): Builder => $roleQuery
                                ->where('name', 'superadmin')
                                ->where('guard_name', 'web'),
                        );
                    }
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
                        if ($this->isScholarshipStaff()) {
                            $query->whereDoesntHave(
                                'roles',
                                fn (Builder $roleQuery): Builder => $roleQuery
                                    ->where('name', 'superadmin')
                                    ->where('guard_name', 'web'),
                            );
                        }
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
            $this->isScholarshipStaff(),
            fn (Builder $query): Builder => $query->where('slug', '!=', Team::SUPER_ADMIN_TEAM_SLUG),
        );
    }

    private function ensureVisibleTeam(Team $team): void
    {
        if ($this->isScholarshipStaff()) {
            abort_unless($team->slug !== Team::SUPER_ADMIN_TEAM_SLUG, 403);
        }
    }

    private function visibleUserTeams(): BelongsToMany
    {
        $teams = auth()->user()->teams();

        if ($this->isScholarshipStaff()) {
            $teams->where('teams.slug', '!=', Team::SUPER_ADMIN_TEAM_SLUG);
        }

        return $teams;
    }

    private function isScholarshipStaff(): bool
    {
        return auth()->user()?->hasAnyRole(['scholarship_head', 'scholarship_assistant']) ?? false;
    }

    private function ensureVisibleTeamUser(User $user): void
    {
        if ($this->isScholarshipStaff()) {
            abort_unless(! $user->hasRole('superadmin'), 403);
        }
    }

    private function resetTeamForm(): void
    {
        $this->isEditing = false;
        $this->editingTeamId = null;
        $this->teamName = '';
    }
}
