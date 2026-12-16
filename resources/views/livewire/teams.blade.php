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
            <flux:button type="button" size="sm" variant="filled" icon="arrow-path" wire:click="$refresh" class="w-full shrink-0 justify-center sm:w-auto">Refresh</flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="filled"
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

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Team filters">
        <div class="flex items-center justify-between gap-2">
            <div class="admin-filters-label">Filters</div>
            @if (trim($search) !== '' || $typeFilter !== 'all' || $membershipFilter !== 'all' || $ownerFilter !== 'all')
                <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
            @endif
        </div>
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="sr-only" for="team-search">Search teams by name</label>
            <input
                id="team-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search teams..."
                aria-label="Search teams"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >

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
                    'all' => 'All Leaders',
                    'with-owner' => 'With Leader',
                    'without-owner' => 'Without Leader',
                ]"
            />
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
                @if ($selectedTeamIds !== [])
                    <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearSelection">Clear Selection</flux:button>
                @endif
            </div>
            <x-bulk-action-menu
                :selected-count="count($selectedTeamIds)"
                selected-label="teams"
                single-selection-message="Select at least one more team to open bulk actions."
            >
                <flux:menu.item
                    as="button"
                    type="button"
                    icon="trash"
                    class="w-full cursor-pointer text-rose-600"
                    wire:click="confirmDeleteSelectedTeams"
                >
                    Delete selected
                </flux:menu.item>
            </x-bulk-action-menu>
        </div>
        @error('bulk')
            <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-[600px] sm:min-w-0">
                <flux:table.columns>
                    <flux:table.column class="w-10"></flux:table.column>
                    <flux:table.column>Team</flux:table.column>
                    <flux:table.column>Members</flux:table.column>
                    <flux:table.column>Leader</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($teams as $team)
                        @php
                            $owner = $team->owner->first();
                            $logoUrl = $team->logoUrl();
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
                                <div class="admin-user-cell flex items-center gap-3">
                                    @if ($logoUrl)
                                        <img
                                            src="{{ $logoUrl }}"
                                            alt="{{ $team->name }} logo"
                                            class="size-9 shrink-0 rounded-lg border border-zinc-200 object-cover dark:border-zinc-700"
                                        >
                                    @else
                                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-blue-500/12 text-blue-600 dark:text-blue-400">
                                            <flux:icon name="user-group" class="size-4" />
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="admin-user-name truncate">{{ $team->name }}</div>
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
                                        @if (! $team->is_system)
                                            <flux:menu.separator />
                                            <flux:menu.item wire:click="confirmDeleteTeam({{ $team->id }})" icon="trash" variant="danger">Delete Team</flux:menu.item>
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

    </div>

    @if ($showMembersModal && $selectedTeam)
        <div
            class="grc-modal-backdrop z-[60]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="manage-members-modal-title"
            x-on:keydown.escape.window="$wire.closeMembers()"
            x-on:click.self="$wire.closeMembers()"
            data-team-members-modal
        >
            <div class="grc-modal-frame grc-wide-modal-frame mx-auto">
                <div class="grc-modal-shell space-y-4 overflow-visible" x-on:click.stop>
                    <div class="grc-modal-header">
                        <div class="flex min-w-0 items-center gap-3">
                            @if ($selectedTeam->logoUrl())
                                <img src="{{ $selectedTeam->logoUrl() }}" alt="{{ $selectedTeam->name }} logo" class="size-10 shrink-0 rounded-lg border border-zinc-200 object-cover dark:border-zinc-700">
                            @else
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-blue-500/12 text-blue-600 dark:text-blue-400">
                                    <flux:icon name="user-group" class="size-5" />
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h3 id="manage-members-modal-title" class="truncate">Manage Members — {{ $selectedTeam->name }}</h3>
                                <p class="grc-modal-subtitle mt-0.5">{{ number_format($selectedTeamMemberCount) }} {{ Str::plural('member', $selectedTeamMemberCount) }}</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            wire:click="closeMembers"
                            aria-label="Close manage members modal"
                            class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                        >
                            <flux:icon name="x-mark" class="size-4" />
                        </button>
                    </div>

                    <div class="space-y-3.5">
                        <div class="space-y-2.5">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <input
                                    type="search"
                                    wire:model.live.debounce.300ms="memberSearch"
                                    placeholder="Search members or type name / ID to add..."
                                    aria-label="Search members or active users"
                                    autocomplete="off"
                                    class="min-h-10 w-full flex-1 rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                                >
                                <div class="flex shrink-0 items-center gap-2">
                                    @if (trim($memberSearch) !== '')
                                        <flux:button type="button" size="sm" variant="filled" icon="x-mark" wire:click="$set('memberSearch', '')">
                                            Clear
                                        </flux:button>
                                    @endif
                                    <flux:button type="button" size="sm" variant="filled" icon="arrow-up-tray" wire:click="openTeamImportModal">
                                        Import
                                    </flux:button>
                                    <flux:button type="button" size="sm" variant="filled" icon="arrow-down-tray" wire:click="exportTeamMembers" wire:loading.attr="disabled" wire:target="exportTeamMembers">
                                        Export CSV
                                    </flux:button>
                                </div>
                            </div>

                            @if (mb_strlen(trim($memberSearch)) >= 2 && $memberId === '')
                                <div class="max-h-48 overflow-y-auto rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-950" role="listbox" aria-label="Active accounts available to add">
                                    @forelse ($availableMembers as $candidate)
                                        <button
                                            type="button"
                                            role="option"
                                            aria-selected="false"
                                            wire:key="team-member-option-{{ $candidate->id }}"
                                            wire:click="selectMember({{ $candidate->id }})"
                                            class="flex w-full items-center justify-between gap-4 border-b border-zinc-100 px-3 py-2.5 text-left last:border-b-0 hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-900"
                                        >
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $candidate->name }}</span>
                                                <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $candidate->user_code ?: ($candidate->email ?: 'No ID or email') }}</span>
                                            </span>
                                            <span class="shrink-0 text-xs font-medium text-red-600 dark:text-red-400">Select to add</span>
                                        </button>
                                    @empty
                                        <p class="px-3 py-2.5 text-sm text-zinc-500 dark:text-zinc-400">No additional active accounts match.</p>
                                    @endforelse
                                </div>
                            @elseif ($selectedMember)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 dark:border-zinc-700 dark:bg-zinc-800/60">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $selectedMember->name }}</p>
                                        <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $selectedMember->user_code ?: ($selectedMember->email ?: 'No ID or email') }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <flux:button type="button" size="sm" variant="filled" wire:click="$set('memberId', '')">Cancel</flux:button>
                                        <flux:button type="button" size="sm" variant="primary" wire:click="addMember" wire:loading.attr="disabled" wire:target="addMember">
                                            Add Member
                                        </flux:button>
                                    </div>
                                </div>
                            @endif

                            <flux:error name="memberId" />
                        </div>

                        <div
                            class="admin-table-panel overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-800"
                            data-responsive-table="scroll"
                            role="region"
                            aria-label="Team members table"
                            tabindex="0"
                        >
                            <flux:table class="w-full text-sm">
                                <flux:table.columns>
                                    <flux:table.column class="w-[42%]">Member</flux:table.column>
                                    <flux:table.column class="w-[26%]">Department</flux:table.column>
                                    <flux:table.column class="w-[16%]">Role</flux:table.column>
                                    <flux:table.column align="end" class="w-[16%]">Actions</flux:table.column>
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
                                                <div class="flex items-center gap-2.5">
                                                    <flux:avatar size="xs" :name="$member->name" />
                                                    <div class="min-w-0">
                                                        <div class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $member->name }}</div>
                                                        <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $member->user_code ?: $member->email }}</div>
                                                    </div>
                                                </div>
                                            </flux:table.cell>
                                            <flux:table.cell class="truncate text-zinc-600 dark:text-zinc-300">
                                                {{ $member->department?->name ?? '—' }}
                                            </flux:table.cell>
                                            <flux:table.cell>
                                                <flux:badge class="grc-tag" size="sm" :color="$teamRole === 'owner' ? 'emerald' : 'zinc'">
                                                    {{ $teamRole === 'owner' ? 'Leader' : 'Member' }}
                                                </flux:badge>
                                            </flux:table.cell>
                                            <flux:table.cell class="text-right">
                                                @if ($teamRole === 'owner')
                                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Team Leader</span>
                                                @else
                                                    <flux:dropdown position="bottom" align="end">
                                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                                        <flux:menu>
                                                            <flux:menu.item
                                                                wire:click="confirmRemoveMember({{ $member->id }})"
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
                                            <flux:table.cell colspan="4" class="py-6 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                                No members found.
                                            </flux:table.cell>
                                        </flux:table.row>
                                    @endforelse
                                </flux:table.rows>
                            </flux:table>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                        <div class="min-w-0 flex-1">
                            <x-attendance-pagination :paginator="$teamMembers" />
                        </div>
                        <flux:button type="button" variant="filled" wire:click="closeMembers" class="shrink-0">Close</flux:button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div
        x-show="showTeamModal"
        x-cloak
        x-on:keydown.escape.window="if (showTeamModal) { showTeamModal = false; $wire.closeTeamModal(); }"
        x-on:click.self="showTeamModal = false; $wire.closeTeamModal()"
        class="grc-modal-backdrop z-50"
        role="dialog"
        aria-modal="true"
        aria-labelledby="team-modal-title"
    >
        <div class="grc-modal-frame mx-auto max-w-lg">
            <div class="grc-modal-shell" x-on:click.stop>
                <div class="grc-modal-header">
                    <h3 id="team-modal-title">
                        {{ $isEditing ? 'Edit Team' : 'Create Team' }}
                    </h3>
                </div>

                <form wire:submit="saveTeam" class="grc-modal-body space-y-5">
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">Team logo</label>
                        <div class="mt-2 flex items-center gap-4">
                            @if ($teamLogo)
                                <img src="{{ $teamLogo->temporaryUrl() }}" alt="Team logo preview" class="size-14 shrink-0 rounded-xl border border-zinc-200 object-cover dark:border-zinc-700">
                            @elseif ($existingTeamLogoUrl)
                                <img src="{{ $existingTeamLogoUrl }}" alt="Current team logo" class="size-14 shrink-0 rounded-xl border border-zinc-200 object-cover dark:border-zinc-700">
                            @else
                                <div class="flex size-14 shrink-0 items-center justify-center rounded-xl border border-dashed border-zinc-300 bg-zinc-50 text-zinc-400 dark:border-zinc-700 dark:bg-zinc-900">
                                    <flux:icon name="photo" class="size-6" />
                                </div>
                            @endif

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <input
                                    type="file"
                                    wire:model="teamLogo"
                                    accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                    aria-label="Upload team logo"
                                    class="block w-full text-xs text-zinc-500 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-200 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-zinc-800 hover:file:bg-zinc-300 dark:text-zinc-400 dark:file:bg-zinc-700 dark:file:text-zinc-100 dark:hover:file:bg-zinc-600"
                                >
                                @if ($teamLogo || $existingTeamLogoUrl)
                                    <button type="button" wire:click="clearTeamLogo" class="text-xs font-medium text-rose-600 hover:underline dark:text-rose-400">Remove logo</button>
                                @else
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">PNG, JPG, WebP or SVG up to 2MB.</p>
                                @endif
                            </div>
                        </div>
                        <flux:error name="teamLogo" />
                    </div>

                    <div>
                        <flux:input
                            wire:model.defer="teamName"
                            label="Team name"
                            placeholder="e.g. Scholarship Operations"
                            required
                            autofocus
                        />
                        <flux:error name="teamName" />
                    </div>

                    <div>
                        <flux:select wire:model="teamLeaderId" label="Assign handler (Scholarship Head / Assistant)">
                            <option value="">{{ $isEditing ? 'Keep current handler' : 'Default (Current user)' }}</option>
                            @foreach ($leaderOptions as $leaderOption)
                                @php
                                    $posLabel = $leaderOption->scholarship_position === 'scholar_head'
                                        ? 'Scholarship Head'
                                        : 'Scholarship Assistant';
                                @endphp
                                <option value="{{ $leaderOption->id }}">
                                    {{ $leaderOption->name }} — {{ $posLabel }}
                                </option>
                            @endforeach
                        </flux:select>
                        <flux:error name="teamLeaderId" />
                    </div>

                    <div class="grc-modal-footer">
                        <flux:button
                            type="button"
                            variant="filled"
                            x-on:click="showTeamModal = false"
                            wire:click="closeTeamModal"
                        >
                            Cancel
                        </flux:button>
                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveTeam,teamLogo">
                            <span wire:loading.remove wire:target="saveTeam">{{ $isEditing ? 'Save Changes' : 'Create Team' }}</span>
                            <span wire:loading wire:target="saveTeam">Saving…</span>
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

    <x-confirm-modal
        :show="$showDeleteTeamModal"
        title="Delete Team"
        confirm-label="Delete Team"
        confirm-action="proceedDeleteTeam"
        cancel-action="cancelDeleteTeam"
        variant="danger"
    >
        Delete team <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingDeleteTeamName }}</strong>? This action cannot be undone.
    </x-confirm-modal>

    <x-confirm-modal
        :show="$showRemoveMemberModal"
        title="Remove Team Member"
        confirm-label="Remove Member"
        confirm-action="proceedRemoveMember"
        cancel-action="cancelRemoveMember"
        variant="danger"
    >
        Remove <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingRemoveMemberName }}</strong> from this team? Their active team selection will be cleared if set to this team.
    </x-confirm-modal>

    <x-confirm-modal
        show-entangle="showDeleteSelectedTeamsModal"
        title="Delete Selected Teams"
        confirm-label="Delete Selected"
        confirm-action="proceedDeleteSelectedTeams"
        cancel-action="cancelDeleteSelectedTeams"
        variant="danger"
    >
        Delete {{ count($selectedTeamIds) }} selected team(s)? System teams cannot be deleted.
    </x-confirm-modal>
</div>
