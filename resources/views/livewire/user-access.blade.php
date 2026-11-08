<div
    x-data="{
        showAccessModal: $wire.entangle('showAccessModal'),
        showResetUserPasswordModal: $wire.entangle('showResetUserPasswordModal'),
        selectedRoles: $wire.entangle('selectedRoles').live,
        selectedPermissions: $wire.entangle('selectedPermissions').live,
        inheritedPermissionIds: $wire.entangle('inheritedPermissionIds').live,
        rolePermissionMap: @js($rolePermissionMap),
        permissionGroups: @js($permissionGroups),
        initialRolesSnapshot: [],
        initialPermissionsSnapshot: [],
        normalizeRoleSelection() {
            this.selectedRoles = [...new Set((this.selectedRoles ?? []).map((value) => Number(value)).filter((value) => value > 0))];
        },
        normalizePermissionSelection() {
            this.selectedPermissions = [...new Set((this.selectedPermissions ?? []).map((value) => Number(value)).filter((value) => value > 0))];
        },
        refreshInheritedPermissions() {
            const inherited = new Set();

            (this.selectedRoles ?? []).map((value) => Number(value)).forEach((roleId) => {
                (this.rolePermissionMap[String(roleId)] ?? []).forEach((permissionId) => inherited.add(Number(permissionId)));
            });

            this.inheritedPermissionIds = [...inherited];
        },
        captureSnapshot() {
            this.initialRolesSnapshot = [...(this.selectedRoles ?? [])].map((value) => Number(value)).sort((a, b) => a - b);
            this.initialPermissionsSnapshot = [...(this.selectedPermissions ?? [])].map((value) => Number(value)).sort((a, b) => a - b);
        },
        hasPendingChanges() {
            const currentRoles = [...(this.selectedRoles ?? [])].map((value) => Number(value)).sort((a, b) => a - b);
            const currentPermissions = [...(this.selectedPermissions ?? [])].map((value) => Number(value)).sort((a, b) => a - b);

            return JSON.stringify(currentRoles) !== JSON.stringify(this.initialRolesSnapshot)
                || JSON.stringify(currentPermissions) !== JSON.stringify(this.initialPermissionsSnapshot);
        },
        attemptCloseAccessModal() {
            if (this.hasPendingChanges() && ! confirm('Discard unsaved access changes?')) {
                return;
            }

            this.showAccessModal = false;
            this.$wire.closeAccessModal();
        },
        isInherited(permissionId) {
            return (this.inheritedPermissionIds ?? []).map((value) => Number(value)).includes(Number(permissionId));
        },
        isChecked(permissionId) {
            const id = Number(permissionId);

            return this.isInherited(id) || (this.selectedPermissions ?? []).map((value) => Number(value)).includes(id);
        },
        groupIds(groupKey) {
            return (this.permissionGroups.find((group) => group.key === groupKey)?.ids ?? []).map((value) => Number(value));
        },
        eligibleGroupIds(groupKey) {
            return this.groupIds(groupKey).filter((permissionId) => ! this.isInherited(permissionId));
        },
        setGroup(groupKey, shouldSelect) {
            const ids = this.eligibleGroupIds(groupKey);
            const selected = new Set((this.selectedPermissions ?? []).map((value) => Number(value)));

            ids.forEach((permissionId) => {
                if (shouldSelect) {
                    selected.add(permissionId);
                } else {
                    selected.delete(permissionId);
                }
            });

            this.selectedPermissions = [...selected];
            this.normalizePermissionSelection();
        },
        setAllDirectPermissions(shouldSelect) {
            const allDirectIds = this.permissionGroups
                .flatMap((group) => group.ids.map((value) => Number(value)))
                .filter((permissionId) => ! this.isInherited(permissionId));

            if (! shouldSelect) {
                this.selectedPermissions = (this.selectedPermissions ?? [])
                    .map((value) => Number(value))
                    .filter((permissionId) => this.isInherited(permissionId));

                return;
            }

            const selected = new Set((this.selectedPermissions ?? []).map((value) => Number(value)));
            allDirectIds.forEach((permissionId) => selected.add(permissionId));
            this.selectedPermissions = [...selected];
            this.normalizePermissionSelection();
        },
        selectedCount(groupKey = null) {
            if (groupKey === null) {
                return this.permissionGroups
                    .flatMap((group) => group.ids)
                    .filter((permissionId) => this.isChecked(permissionId))
                    .length;
            }

            return this.groupIds(groupKey).filter((permissionId) => this.isChecked(permissionId)).length;
        },
        init() {
            this.$watch('selectedRoles', () => {
                this.normalizeRoleSelection();
                this.refreshInheritedPermissions();
            });

            this.$watch('selectedPermissions', () => this.normalizePermissionSelection());

            this.$watch('showAccessModal', (value) => {
                if (value) {
                    this.refreshInheritedPermissions();
                    this.captureSnapshot();
                }
            });
        },
    }"
    class="flex w-full flex-1 flex-col gap-4 rounded-xl"
>
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Super Admin</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>User Access</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="key" class="size-5" />
            </div>
            <flux:heading size="xl">User Access</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Update user roles and direct permission grants.</flux:text>
    </div>

    @if (session('generated_password'))
        <div class="rounded-xl border border-emerald-400/45 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
            <strong>Temporary password:</strong>
            <code class="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 font-mono font-bold dark:bg-emerald-950/60">{{ session('generated_password') }}</code>
            <span class="ml-1">Share it securely. It will not be shown again.</span>
        </div>
    @endif

    <div class="admin-page">
        <div class="admin-header">
            <div class="flex flex-wrap items-center gap-2 w-full">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Search name, code, email" size="sm" class="w-full sm:w-[150px]" />
            </div>
        </div>

        <flux:separator class="mb-6" />

    @error('user')
        <div class="rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">{{ $message }}</div>
    @enderror

        <section class="admin-card admin-card-pad mt-4 border-white/10">
            <span class="sr-only">Access Assignment Matrix</span>
            <div class="admin-filters-label">Filters</div>
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
                <div class="grid flex-1 gap-3 md:grid-cols-2">
                    <x-filter-dropdown
                        model="statusFilter"
                        :value="$statusFilter"
                        :options="[
                            'all' => 'All Status',
                            'active' => 'Active',
                            'inactive' => 'Inactive',
                        ]"
                    />
                    <x-filter-dropdown
                        model="roleFilter"
                        :value="$roleFilter"
                        :options="collect(['all' => 'All Roles'])->merge($roleFilterOptions)->all()"
                    />
                </div>
                <flux:button type="button" size="sm" variant="outline" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
            </div>
        </section>

        <div class="admin-card admin-table-panel mt-4">
            <div class="overflow-x-auto scrollbar-hide">
                <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column>Name</flux:table.column>
                        <flux:table.column>Employee ID</flux:table.column>
                        <flux:table.column>Email</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column>Roles</flux:table.column>
                        <flux:table.column>Direct Permissions</flux:table.column>
                        <flux:table.column>Updated</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($users as $user)
                        <flux:table.row wire:key="access-row-{{ $user->id }}">
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $user->name }}</flux:table.cell>
                            <flux:table.cell>{{ $user->user_code ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $user->email ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $user->department?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="grc-tag grc-status-badge {{ ($user->status ?? 'active') === 'active' ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    {{ ucfirst($user->status ?? 'active') }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($user->roles as $role)
                                        <span class="grc-tag grc-role-badge">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">No role</span>
                                    @endforelse
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $user->permissions_count }}</flux:table.cell>
                            <flux:table.cell>{{ optional($user->updated_at)->format('M d, Y h:i A') ?? '-' }}</flux:table.cell>
                            <flux:table.cell data-col="actions">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item
                                            x-on:click="showAccessModal = true"
                                            wire:click="openEditModal({{ $user->id }})"
                                            icon="pencil-square"
                                        >Edit Access</flux:menu.item>
                                        <flux:menu.item
                                            x-on:click="showResetUserPasswordModal = true"
                                            wire:click="confirmResetUserPassword({{ $user->id }})"
                                            icon="key"
                                        >Reset Password</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="9" class="py-0">
                                <x-attendance-empty-state icon="users" title="No users found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
                </flux:table>
            </div>

        <x-attendance-pagination
            :paginator="$users"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
        </div>
    </div>

    <div x-show="showResetUserPasswordModal" x-cloak class="grc-modal-backdrop z-[60]">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reset User Password</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">The default password uses the user&apos;s last name and ID/code (for example, <code class="font-mono">delacruzGRC100</code>) and will be shown once after the reset. Continue?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showResetUserPasswordModal = false" wire:click="cancelResetUserPassword">Cancel</flux:button>
                    <flux:button type="button" variant="primary" wire:click="proceedResetUserPassword">
                        <span>Reset Password</span>
                    </flux:button>
                </div>
            </div>
    </div>

    <div x-show="showAccessModal" x-cloak class="grc-modal-backdrop z-50">
            <div class="grc-modal-shell max-w-6xl">
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Edit User Access</h3>
                </div>

                <form wire:submit.prevent="saveAccess" class="space-y-4 px-5 py-4">
                    <div class="grid gap-4 rounded-xl border border-zinc-200 p-4 md:grid-cols-2 dark:border-zinc-700">
                        <div>
                            <p class="text-xs uppercase tracking-wide text-zinc-500">Name</p>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $editingUserName }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-zinc-500">Employee ID</p>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $editingUserCode }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-zinc-500">Email</p>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $editingUserEmail }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-zinc-500">Department</p>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $editingUserDepartment }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-zinc-500">Status</p>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ ucfirst($editingUserStatus) }}</p>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Primary system role <span class="text-rose-500" aria-hidden="true">*</span></p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Select exactly one role. Inherited permissions update automatically.</p>
                                </div>
                            </div>
                            <div class="mt-2 grid max-h-72 gap-2 overflow-auto rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                                @foreach ($roleOptions as $roleId => $roleName)
                                    <label class="grc-permission-option">
                                        <input type="radio" name="primary-system-role" value="{{ $roleId }}" :checked="selectedRoles.includes(Number('{{ $roleId }}'))" x-on:change="selectedRoles = [Number($event.target.value)]" class="border-zinc-300 text-sky-500 focus:ring-sky-500">
                                        <span>{{ str($roleName)->headline() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('selectedRoles') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            @error('selectedRoles.*') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Effective Permissions</p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Locked items come from roles. Direct toggles only affect extra user-specific grants.</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <flux:button type="button" size="xs" variant="outline" icon="check" x-on:click="setAllDirectPermissions(true)" wire:click="selectAllDirectPermissions">Select All</flux:button>
                                    <flux:button type="button" size="xs" variant="outline" icon="x-mark" x-on:click="setAllDirectPermissions(false)" wire:click="clearAllDirectPermissions">Unselect All</flux:button>
                                </div>
                            </div>
                            <div class="mt-3 space-y-3">
                                @foreach ($permissionGroups as $group)
                                    <section class="grc-permission-group-card">
                                        <div class="flex flex-col gap-3 border-b border-zinc-200 px-4 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                                            <div>
                                                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $group['label'] }}</p>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                                    <span x-text="selectedCount('{{ $group['key'] }}')"></span> / {{ count($group['ids']) }} effective
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <flux:button type="button" size="xs" variant="outline" icon="check" x-on:click="setGroup('{{ $group['key'] }}', true)" wire:click="selectDirectPermissionGroup('{{ $group['key'] }}')">Select All</flux:button>
                                                <flux:button type="button" size="xs" variant="outline" icon="x-mark" x-on:click="setGroup('{{ $group['key'] }}', false)" wire:click="clearDirectPermissionGroup('{{ $group['key'] }}')">Unselect All</flux:button>
                                            </div>
                                        </div>
                                        <div class="grid gap-2 px-4 py-4 md:grid-cols-2">
                                            @foreach ($group['permissions'] as $permission)
                                                <label class="grc-permission-option" :class="{ 'is-inherited': isInherited({{ $permission['id'] }}) }">
                                                    <input
                                                        type="checkbox"
                                                        value="{{ $permission['id'] }}"
                                                        x-model="selectedPermissions"
                                                        :checked="isChecked({{ $permission['id'] }})"
                                                        :disabled="isInherited({{ $permission['id'] }})"
                                                        x-on:change="normalizePermissionSelection()"
                                                        class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500"
                                                    >
                                                    <span>{{ $permission['name'] }}</span>
                                                    <span x-show="isInherited({{ $permission['id'] }})" x-cloak class="grc-tag grc-permission-pill">Role</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </section>
                                @endforeach
                            </div>
                            @error('selectedPermissions.*') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="ghost" x-on:click="attemptCloseAccessModal()">Cancel</flux:button>
                        <flux:button type="submit" variant="primary">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 12 2 2 4-4" />
                            </svg>
                            <span>Save Access</span>
                        </flux:button>
                    </div>
                </form>
            </div>
    </div>
</div>


