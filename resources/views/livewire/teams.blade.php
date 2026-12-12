<div
    x-data="{
        showTeamModal: $wire.entangle('showTeamModal'),
        showTeamImportModal: $wire.entangle('showTeamImportModal'),
        showMembersModal: $wire.entangle('showMembersModal'),
    }"
    class="flex w-full flex-1 flex-col gap-4 rounded-xl"
    data-team-management
>
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Super Admin</flux:breadcrumbs.item>
            @if ($selectedTeam && $showMembersModal)
                <flux:breadcrumbs.item href="#" wire:click.prevent="closeMembers">Teams</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ $selectedTeam->name }}</flux:breadcrumbs.item>
            @else
                <flux:breadcrumbs.item>Teams</flux:breadcrumbs.item>
            @endif
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="user-group" class="size-5" />
            </div>
            <flux:heading size="xl">Teams</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Organize staff workspaces and assign active users.</flux:text>
    </div>

    <div class="admin-page">
    @if (! $selectedTeam || ! $showMembersModal)
    <div class="admin-header">
        <div>
            <flux:heading>Team Management</flux:heading>
            <flux:subheading>Organize staff workspaces and assign active users.</flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:input
                wire:model.live.debounce.300ms="search"
                size="sm"
                placeholder="Search teams..."
                class="w-full sm:w-[150px]"
                aria-label="Search teams"
            />
            <flux:button type="button" size="sm" variant="primary" icon="arrow-path" wire:click="$refresh" class="w-full shrink-0 justify-center sm:w-auto">Refresh</flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="primary"
                icon="arrow-up-tray"
                x-on:click="showTeamImportModal = true"
                wire:click="openTeamImportModal"
                class="w-full shrink-0 justify-center sm:w-auto"
            >
                Upload Team List
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="primary"
                icon="plus"
                x-on:click="showTeamModal = true"
                wire:click="openCreateModal"
                class="w-full shrink-0 justify-center sm:w-auto"
            >
                Add Team
            </flux:button>
        </div>
    </div>

    @if ($teamImportMessage !== '')
        <div class="rounded-xl border border-emerald-400/45 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-200">
            {{ $teamImportMessage }}
        </div>
    @endif

    @if ($teamImportErrors !== [])
        <div class="rounded-xl border border-rose-400/45 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-100">
            <div class="flex items-center justify-between gap-3">
                <p class="font-semibold">Team list import errors</p>
                <span class="text-xs uppercase tracking-wide">{{ count($teamImportErrors) }} issue{{ count($teamImportErrors) === 1 ? '' : 's' }}</span>
            </div>
            <ul class="mt-3 space-y-1 text-xs">
                @foreach (collect($teamImportErrors)->take(12) as $errorMessage)
                    <li>{{ $errorMessage }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <flux:separator class="mb-6" />

    <div class="grid gap-4 md:grid-cols-4">
        @foreach ($teamStats as $stat)
            <section class="admin-stat">
                <div class="admin-stat-inline">
                    <div class="admin-stat-icon {{ $stat['iconClass'] }}">
                        <flux:icon :name="$stat['icon']" class="size-5" />
                    </div>
                    <div>
                        <div class="admin-stat-value">{{ $stat['value'] }}</div>
                        <div class="admin-stat-label">{{ $stat['label'] }}</div>
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    <section class="admin-card admin-card-pad mt-4 border-white/10">
        <div class="admin-filters-label">Filters</div>
        <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
            <div class="grid flex-1 gap-3 md:grid-cols-3">
                <x-filter-dropdown
                    model="typeFilter"
                    :value="$typeFilter"
                    :options="[
                        'all' => 'All Team Types',
                        'shared' => 'Shared Teams',
                        'personal' => 'Personal Teams',
                    ]"
                />

                <x-filter-dropdown
                    model="membershipFilter"
                    :value="$membershipFilter"
                    :options="[
                        'all' => 'All Memberships',
                        'with-members' => 'With Members',
                        'without-members' => 'Without Members',
                    ]"
                />

                <x-filter-dropdown
                    model="ownerFilter"
                    :value="$ownerFilter"
                    :options="[
                        'all' => 'All Owners',
                        'with-owner' => 'With Owner',
                        'without-owner' => 'Without Owner',
                    ]"
                />
            </div>

            <flux:button type="button" size="sm" variant="outline" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                    <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select teams on this page">
                    Select page
                </label>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedTeamIds) }} selected</span>
            </div>
            <flux:button type="button" size="xs" variant="danger" icon="trash" wire:click="confirmDeleteSelectedTeams" :disabled="$selectedTeamIds === []">Delete Selected</flux:button>
        </div>
        @error('bulk')
            <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-[600px] sm:min-w-0">
                <flux:table.columns>
                    <flux:table.column class="w-10"></flux:table.column>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Team</flux:table.column>
                    <flux:table.column>Members</flux:table.column>
                    <flux:table.column>Owner</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($teams as $team)
                        @php
                            $owner = $team->owner->first();
                        @endphp
                        <flux:table.row wire:key="team-row-{{ $team->id }}">
                            <flux:table.cell>
                                <input
                                    type="checkbox"
                                    value="{{ $team->id }}"
                                    wire:model.live="selectedTeamIds"
                                    @disabled($team->slug === \App\Models\Team::SUPER_ADMIN_TEAM_SLUG)
                                    aria-label="Select {{ $team->name }}"
                                    class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                >
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-2">
                                    <div class="flex size-8 items-center justify-center rounded-lg" style="background: #3b82f618; color: #3b82f6">
                                        <flux:icon name="user-group" class="size-4" />
                                    </div>
                                    <span class="font-mono text-[var(--admin-text)]">{{ strtoupper(substr((string) $team->slug, 0, 6)) }}</span>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="admin-user-cell">
                                    <div>
                                        <div class="admin-user-name">{{ $team->name }}</div>
                                        <div class="admin-user-meta">{{ $team->slug }}</div>
                                    </div>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <span class="font-semibold text-[var(--admin-text)]">{{ $team->members_count }}</span>
                                <span class="admin-user-meta"> member{{ $team->members_count === 1 ? '' : 's' }}</span>
                            </flux:table.cell>
                            <flux:table.cell>
                                @if ($owner)
                                    <div class="admin-user-name">{{ $owner->name }}</div>
                                    <div class="admin-user-meta">{{ $owner->email }}</div>
                                @else
                                    <span class="admin-user-meta">Unassigned</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge class="grc-tag" color="green" size="sm">Active</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="manageMembers({{ $team->id }})" icon="users">Manage Members</flux:menu.item>
                                        <flux:menu.item
                                            wire:click="openEditModal({{ $team->id }})"
                                            x-on:click="showTeamModal = true"
                                            icon="pencil-square"
                                        >Edit Team</flux:menu.item>
                                        @if (in_array($team->id, $userTeamIds, true))
                                            @if (auth()->user()->current_team_id === $team->id)
                                                <flux:menu.item icon="check-circle" disabled>Current Team</flux:menu.item>
                                            @else
                                                <flux:menu.item wire:click="switchTeam({{ $team->id }})" icon="arrow-path">Switch to Team</flux:menu.item>
                                            @endif
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-0">
                                <x-attendance-empty-state
                                    icon="user-group"
                                    title="No teams found."
                                    description="Create a team to start organizing users."
                                />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination :paginator="$teams" />
    </div>
    @else
        <div class="space-y-4" data-team-members-modal>
            <div class="admin-header">
                <div class="min-w-0">
                    <flux:heading>Manage Members — {{ $selectedTeam->name }}</flux:heading>
                    <flux:subheading>{{ number_format($selectedTeamMemberCount) }} {{ Str::plural('member', $selectedTeamMemberCount) }} · Add members, find accounts, or update team roles.</flux:subheading>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <flux:button type="button" size="sm" variant="outline" icon="arrow-left" wire:click="closeMembers">
                        Back to Teams
                    </flux:button>
                    <flux:button type="button" size="sm" variant="primary" icon="arrow-path" wire:click="$refresh">
                        Refresh
                    </flux:button>
                </div>
            </div>

            <flux:separator class="mb-6" />

            <section class="grid gap-4 md:grid-cols-2 lg:grid-cols-3" aria-label="Team member summary">
                @foreach ([
                    ['label' => 'Total members', 'value' => $selectedTeamMemberCount, 'icon' => 'users', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                    ['label' => 'Owners & admins', 'value' => $selectedTeamAdminCount, 'icon' => 'shield-check', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                    ['label' => 'Members', 'value' => $selectedTeamRegularCount, 'icon' => 'user', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
                ] as $stat)
                    <section class="admin-stat" wire:key="team-member-stat-{{ $loop->index }}">
                        <div class="admin-stat-inline">
                            <div class="admin-stat-icon {{ $stat['iconClass'] }}">
                                <flux:icon :name="$stat['icon']" class="size-5" />
                            </div>
                            <div>
                                <div class="admin-stat-value">{{ number_format($stat['value']) }}</div>
                                <div class="admin-stat-label">{{ $stat['label'] }}</div>
                            </div>
                        </div>
                    </section>
                @endforeach
            </section>

            <section aria-label="Search and manage team members" class="admin-card admin-card-pad mt-4 min-w-0">
                <div class="admin-filters-label">Search members or active users</div>
                <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_220px_auto]">
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="memberSearch"
                        placeholder="Name, Student ID, or email"
                        aria-label="Search members or active users"
                        autocomplete="off"
                        class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                    >
                    <select
                        wire:model.live="memberRoleFilter"
                        aria-label="Filter by team role"
                        class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                    >
                        <option value="all">All roles</option>
                        <option value="owner">Owner</option>
                        <option value="admin">Admin</option>
                        <option value="member">Member</option>
                    </select>
                    <flux:button
                        type="button"
                        size="sm"
                        variant="outline"
                        icon="x-mark"
                        x-on:click="$wire.set('memberSearch', ''); $wire.set('memberRoleFilter', 'all')"
                        class="min-h-10 shrink-0"
                    >
                        Clear Filters
                    </flux:button>
                </div>

                @if (mb_strlen(trim($memberSearch)) >= 2 && $memberId === '')
                    <div class="mt-3 max-h-56 overflow-y-auto rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-950" role="listbox" aria-label="Active accounts available to add">
                        @forelse ($availableMembers as $candidate)
                            <button
                                type="button"
                                role="option"
                                aria-selected="false"
                                wire:key="team-member-option-{{ $candidate->id }}"
                                wire:click="selectMember({{ $candidate->id }})"
                                class="flex w-full items-center justify-between gap-4 border-b border-zinc-100 px-3 py-2.5 text-left last:border-b-0 hover:bg-zinc-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-red-500 dark:border-zinc-800 dark:hover:bg-zinc-900"
                            >
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $candidate->name }}</span>
                                    <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $candidate->user_code ?: ($candidate->email ?: 'No student ID or email') }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-medium text-red-600 dark:text-red-400">Select to add</span>
                            </button>
                        @empty
                            <p class="px-3 py-3 text-sm text-zinc-500 dark:text-zinc-400">No additional active accounts match. Matching team members appear in the roster below.</p>
                        @endforelse
                    </div>
                @elseif ($selectedMember)
                    <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
                        <p class="min-w-0 text-sm text-zinc-600 dark:text-zinc-300">
                            Selected to add: <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedMember->name }}</span>
                            <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $selectedMember->user_code ?: ($selectedMember->email ?: 'No ID or email') }}</span>
                        </p>
                        <div class="flex flex-wrap items-end gap-3">
                            <flux:select wire:model="memberRole" label="Assign team role" size="sm">
                                @foreach ($memberRoles as $role)
                                    <option value="{{ $role['value'] }}">{{ $role['label'] }}</option>
                                @endforeach
                            </flux:select>
                            <flux:button type="button" size="sm" variant="primary" wire:click="addMember">
                                Add Member
                            </flux:button>
                        </div>
                    </div>
                @else
                    <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">Search once to filter current members or find an active account to add.</p>
                @endif

                <flux:error name="memberId" />
                <flux:error name="memberRole" />
            </section>

            <div class="admin-card admin-table-panel mt-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Team Members</span>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ number_format($selectedTeamMemberCount) }} total</span>
                    </div>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Manage roles from each row</span>
                </div>
                <div class="min-w-0 overflow-x-auto admin-table-wrap" data-responsive-table="scroll" role="region" aria-label="Team member list" tabindex="0">
                    <flux:table class="min-w-[860px] text-sm">
                    <flux:table.columns>
                        <flux:table.column>Member</flux:table.column>
                        <flux:table.column>Email</flux:table.column>
                        <flux:table.column>Team role</flux:table.column>
                        <flux:table.column class="text-right">Actions</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($teamMembers as $member)
                            @php
                                $teamRole = $member->pivot->role instanceof \App\Enums\TeamRole
                                    ? $member->pivot->role->value
                                    : (string) $member->pivot->role;
                            @endphp
                            <flux:table.row wire:key="team-member-row-{{ $selectedTeam->id }}-{{ $member->id }}">
                                <flux:table.cell>
                                    <div class="admin-user-cell">
                                        <flux:avatar size="xs" :name="$member->name" />
                                        <div class="min-w-0">
                                            <div class="admin-user-name truncate">{{ $member->name }}</div>
                                            <div class="admin-user-meta truncate">{{ $member->user_code ?: 'No student ID' }}</div>
                                        </div>
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell>{{ $member->email ?: 'No email on file' }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge class="grc-tag" :color="$teamRole === 'owner' ? 'amber' : 'blue'" size="sm">
                                        {{ ucfirst($teamRole) }}
                                    </flux:badge>
                                </flux:table.cell>
                                <flux:table.cell data-col="actions">
                                    @if ($teamRole === 'owner')
                                        <span class="admin-user-meta">Protected</span>
                                    @else
                                        <flux:dropdown position="bottom" align="end">
                                            <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                            <flux:menu>
                                                @foreach ($memberRoles as $role)
                                                    <flux:menu.item
                                                        wire:click="updateMemberRole({{ $member->id }}, '{{ $role['value'] }}')"
                                                    >Make {{ $role['label'] }}</flux:menu.item>
                                                @endforeach
                                                <flux:menu.item
                                                    wire:click="removeMember({{ $member->id }})"
                                                    variant="danger"
                                                >Remove Member</flux:menu.item>
                                            </flux:menu>
                                        </flux:dropdown>
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="4" class="py-0">
                                    <x-attendance-empty-state
                                        icon="users"
                                        title="No members match these filters."
                                        description="Clear the search or role filter, or add an active account."
                                    />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                    </flux:table>
                </div>
                <x-attendance-pagination :paginator="$teamMembers" />
            </div>
        </div>
    @endif

    </div>

    <div
        x-show="showTeamModal"
        x-cloak
        class="grc-modal-backdrop z-50"
        role="dialog"
        aria-modal="true"
        aria-labelledby="team-modal-title"
    >
        <div class="grc-modal-frame mx-auto max-w-lg">
            <div class="grc-modal-shell">
                <div class="grc-modal-header">
                    <h3 id="team-modal-title" class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                        {{ $isEditing ? 'Edit Team' : 'Create Team' }}
                    </h3>
                </div>

                <form wire:submit="saveTeam" class="grc-modal-body space-y-5">
                    <flux:input
                        wire:model.defer="teamName"
                        label="Team name"
                        placeholder="e.g. Attendance Operations"
                        required
                        autofocus
                    />
                    <flux:error name="teamName" />

                    <div class="grc-modal-footer">
                        <flux:button
                            type="button"
                            variant="filled"
                            x-on:click="showTeamModal = false"
                            wire:click="closeTeamModal"
                        >
                            Cancel
                        </flux:button>
                        <flux:button type="submit" variant="primary">
                            {{ $isEditing ? 'Save Changes' : 'Create Team' }}
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div
        x-show="showTeamImportModal"
        x-cloak
        class="grc-modal-backdrop z-[65]"
        role="dialog"
        aria-modal="true"
        aria-labelledby="team-import-modal-title"
    >
        <div class="grc-modal-frame mx-auto max-w-2xl">
            <div class="grc-modal-shell">
                <div class="grc-modal-header">
                    <h3 id="team-import-modal-title" class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Upload Team List</h3>
                </div>

                <form wire:submit.prevent="processTeamImport" class="grc-modal-body space-y-5">
                    <div class="space-y-2 text-sm text-zinc-600 dark:text-zinc-300">
                        <p>One student per row. Repeat the team name for each student assigned to that team.</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Student name and student ID must match an existing student account. This import only connects students to teams.</p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
                        <p class="text-xs text-zinc-600 dark:text-zinc-300">
                            Excel columns: <span class="font-medium text-zinc-800 dark:text-zinc-100">Team Name, Student Name, Student ID</span>
                        </p>
                        <flux:button
                            type="button"
                            size="sm"
                            variant="filled"
                            wire:click="downloadTeamImportTemplate"
                            wire:loading.attr="disabled"
                            wire:target="downloadTeamImportTemplate"
                        >
                            Download Excel Template
                        </flux:button>
                    </div>

                    <div>
                        <label for="team-import-file" class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Team list file</label>
                        <input
                            id="team-import-file"
                            type="file"
                            wire:model="teamImportFile"
                            accept=".xlsx,.xls,.csv,.txt,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                            class="mt-1 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 file:mr-3 file:rounded file:border-0 file:bg-sky-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-sky-700 hover:file:bg-sky-200 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:file:bg-sky-900/40 dark:file:text-sky-200"
                        >
                        @error('teamImportFile')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Accepted: .xlsx, .xls, .csv. Maximum size: 20 MB.</p>
                    </div>

                    <div class="grc-modal-footer">
                        <flux:button
                            type="button"
                            variant="filled"
                            x-on:click="showTeamImportModal = false"
                            wire:click="closeTeamImportModal"
                        >
                            Cancel
                        </flux:button>
                        <flux:button
                            type="submit"
                            variant="primary"
                            wire:loading.attr="disabled"
                            wire:target="processTeamImport"
                        >
                            <span wire:loading.remove wire:target="processTeamImport">Import Team List</span>
                            <span wire:loading wire:target="processTeamImport">Importing...</span>
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div x-show="$wire.showDeleteSelectedTeamsModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Delete selected teams">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Selected Teams</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Delete {{ count($selectedTeamIds) }} selected team(s)? System teams cannot be deleted.</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="cancelDeleteSelectedTeams">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedDeleteSelectedTeams">Delete Selected</flux:button>
            </div>
        </div>
    </div>
</div>
