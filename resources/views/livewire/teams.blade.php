<div
    x-data="{
        showTeamModal: $wire.entangle('showTeamModal'),
        showTeamImportModal: $wire.entangle('showTeamImportModal'),
    }"
    class="flex w-full flex-1 flex-col gap-4 rounded-xl"
    data-team-management
>
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Super Admin</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Teams</flux:breadcrumbs.item>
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
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-[600px] sm:min-w-0">
                <flux:table.columns>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Team</flux:table.column>
                    <flux:table.column>Members</flux:table.column>
                    <flux:table.column>Owner</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($teams as $team)
                        @php($owner = $team->owner->first())
                        <flux:table.row wire:key="team-row-{{ $team->id }}">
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
                            <flux:table.cell colspan="6" class="py-0">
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

    @if ($selectedTeam)
        <section class="admin-card admin-table-panel">
            <div class="admin-card-head flex items-start justify-between gap-4">
                <div>
                    <h2 class="admin-card-title">{{ $selectedTeam->name }} Members</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Add active users and manage their team roles.</p>
                </div>
                <flux:button
                    type="button"
                    size="sm"
                    variant="ghost"
                    icon="x-mark"
                    wire:click="closeMembers"
                    aria-label="Close team members"
                />
            </div>

            <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_180px_auto] md:items-end">
                    <flux:select wire:model.live="memberId" label="Add user" size="sm" placeholder="Select an active user">
                        <option value="">Select an active user</option>
                        @foreach ($availableMembers as $member)
                            <option value="{{ $member->id }}">{{ $member->name }} · {{ $member->email }}</option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model.live="memberRole" label="Role" size="sm">
                        @foreach ($memberRoles as $role)
                            <option value="{{ $role['value'] }}">{{ $role['label'] }}</option>
                        @endforeach
                    </flux:select>

                    <flux:button type="button" size="sm" variant="primary" icon="user-plus" wire:click="addMember">
                        Add Member
                    </flux:button>
                </div>
                <flux:error name="memberId" />
                <flux:error name="memberRole" />
            </div>

            <div class="overflow-x-auto scrollbar-hide">
                <flux:table class="min-w-[650px] sm:min-w-0">
                    <flux:table.columns>
                        <flux:table.column>Member</flux:table.column>
                        <flux:table.column>Email</flux:table.column>
                        <flux:table.column>Role</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($teamMembers as $member)
                            <flux:table.row wire:key="team-member-row-{{ $selectedTeam->id }}-{{ $member['id'] }}">
                                <flux:table.cell>
                                    <div class="admin-user-cell">
                                        <flux:avatar size="xs" :name="$member['name']" />
                                        <div class="admin-user-name">{{ $member['name'] }}</div>
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell>{{ $member['email'] }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge class="grc-tag" :color="$member['role'] === 'owner' ? 'amber' : 'blue'" size="sm">
                                        {{ ucfirst($member['role']) }}
                                    </flux:badge>
                                </flux:table.cell>
                                <flux:table.cell data-col="actions">
                                    @if ($member['role'] === 'owner')
                                        <span class="admin-user-meta">Protected</span>
                                    @else
                                        <flux:dropdown position="bottom">
                                            <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                            <flux:menu>
                                                @foreach ($memberRoles as $role)
                                                    <flux:menu.item
                                                        wire:click="updateMemberRole({{ $member['id'] }}, '{{ $role['value'] }}')"
                                                        icon="user-circle"
                                                    >Make {{ $role['label'] }}</flux:menu.item>
                                                @endforeach
                                                <flux:menu.item
                                                    wire:click="removeMember({{ $member['id'] }})"
                                                    icon="trash"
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
                                        title="No members found."
                                        description="Add an active user to this team."
                                    />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>
        </section>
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
                        <p>Upload an Excel or CSV file with these required columns:</p>
                        <p class="font-mono text-xs text-zinc-900 dark:text-zinc-100">team_name, student_number, student_name</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">The student number and name must match an existing student account. Existing teams are reused; duplicate memberships are skipped.</p>
                    </div>

                    <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800 dark:border-sky-900/50 dark:bg-sky-950/30 dark:text-sky-200">
                        Example: <code>IT Scholars, STU-001, Ian Tongol</code>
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
</div>
