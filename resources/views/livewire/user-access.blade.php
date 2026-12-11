<div
    x-data="{
        showAccessModal: $wire.entangle('showAccessModal'),
        showDiscardChangesModal: false,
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
            if (this.hasPendingChanges()) {
                this.showDiscardChangesModal = true;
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
    @unless ($embedded)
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
    @endunless

    <div class="admin-page min-w-0">
        @unless ($embedded)
            <div class="admin-header">
                <div class="flex flex-wrap items-center justify-end gap-2 w-full">
                    <flux:button type="button" size="sm" variant="filled" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
                </div>
            </div>

            <flux:separator class="mb-6" />
        @endunless

    @error('user')
        <div class="rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">{{ $message }}</div>
    @enderror

        <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Access assignment filters">
            <span class="sr-only">Access Assignment Matrix</span>
            <div class="admin-filters-label">Filters</div>
            <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="sr-only" for="user-access-search">Search users by name, code, or email</label>
                <input
                    id="user-access-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search name, code, or email"
                    aria-label="Search users by name, code, or email"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
                >
                <select
                    wire:model.live="statusFilter"
                    aria-label="Filter users by status"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                    <option value="all">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <select
                    wire:model.live="roleFilter"
                    aria-label="Filter users by role"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                    <option value="all">All Roles</option>
                    @foreach ($roleFilterOptions as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </section>

        <div class="admin-card admin-table-panel mt-4">
            <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                        <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select eligible users on this page">
                        Select page
                    </label>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedUserIds) }} selected</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <flux:button type="button" size="xs" variant="filled" icon="check-circle" wire:click="bulkSetUserStatus('active')" :disabled="$selectedUserIds === []">Activate</flux:button>
                    <flux:button type="button" size="xs" variant="filled" icon="pause-circle" wire:click="bulkSetUserStatus('inactive')" :disabled="$selectedUserIds === []">Deactivate</flux:button>
                    <flux:button type="button" size="xs" variant="danger" icon="trash" wire:click="confirmDeleteSelectedUsers" :disabled="$selectedUserIds === []">Delete Selected</flux:button>
                </div>
            </div>
            @error('bulk')
                <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
            @enderror
            <div class="w-full overflow-x-auto scrollbar-hide">
                <flux:table class="w-full min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column class="w-10"></flux:table.column>
                        <flux:table.column>Name</flux:table.column>
                        <flux:table.column>Employee ID</flux:table.column>
                        <flux:table.column>Email</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column>Roles</flux:table.column>
                        <flux:table.column class="text-right">Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($users as $user)
                        <flux:table.row wire:key="access-row-{{ $user->id }}">
                            <flux:table.cell>
                                <input
                                    type="checkbox"
                                    value="{{ $user->id }}"
                                    wire:model.live="selectedUserIds"
                                    @disabled($user->id === auth()->id() || $user->isProtectedSuperAdmin())
                                    aria-label="Select {{ $user->name }}"
                                    class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                >
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $user->name }}</flux:table.cell>
                            <flux:table.cell>{{ $user->user_code ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $user->email ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $user->department?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge class="grc-tag" size="sm" :color="($user->status ?? 'active') === 'active' ? 'emerald' : 'rose'">
                                    {{ ucfirst($user->status ?? 'active') }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex max-w-[18rem] flex-nowrap items-center gap-1 overflow-hidden" title="{{ $user->roles->pluck('name')->implode(', ') ?: 'No role' }}">
                                    @forelse ($user->roles as $role)
                                        @php
                                            $roleColor = match ($role->name) {
                                                'superadmin' => 'amber',
                                                'admin' => 'sky',
                                                'department_head' => 'indigo',
                                                'pastor' => 'emerald',
                                                'cell_group_leader' => 'teal',
                                                'employee' => 'zinc',
                                                default => 'zinc',
                                            };
                                        @endphp
                                        <flux:badge class="grc-tag shrink-0" size="sm" :color="$roleColor">
                                            {{ str($role->name)->headline() }}
                                        </flux:badge>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">No role</span>
                                    @endforelse
                                    @if ($user->isProtectedSuperAdmin())
                                        <flux:badge class="grc-tag shrink-0" size="sm" color="rose">Protected</flux:badge>
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item
                                            wire:click="openAccountEditModal({{ $user->id }})"
                                            icon="user"
                                        >Edit Account</flux:menu.item>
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
                                        @if (! $user->isProtectedSuperAdmin())
                                            <flux:menu.item
                                                wire:click="confirmResetUserEmail({{ $user->id }})"
                                                icon="envelope"
                                            >Reset Email</flux:menu.item>
                                        @endif
                                        @if (! $user->hasRole('superadmin') && $canPromoteSuperAdmin)
                                            <flux:menu.item
                                                wire:click="promoteToSuperAdmin({{ $user->id }})"
                                                icon="shield-check"
                                            >Promote to Superadmin</flux:menu.item>
                                        @endif
                                        @if ($user->hasRole('superadmin') && ! $user->isProtectedSuperAdmin() && $user->id !== auth()->id())
                                            <flux:menu.item
                                                wire:click="demoteSuperAdmin({{ $user->id }})"
                                                icon="arrow-down-circle"
                                            >Demote to Admin</flux:menu.item>
                                        @endif
                                        @if ($user->id !== auth()->id() && ! $user->isProtectedSuperAdmin())
                                            <flux:menu.separator />
                                            <flux:menu.item
                                                wire:click="confirmDeleteUser({{ $user->id }})"
                                                icon="trash"
                                                variant="danger"
                                            >Delete</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-0">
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
                                    <flux:button type="button" size="xs" variant="outline" x-on:click="setAllDirectPermissions(true)" wire:click="selectAllDirectPermissions">Select All</flux:button>
                                    <flux:button type="button" size="xs" variant="outline" x-on:click="setAllDirectPermissions(false)" wire:click="clearAllDirectPermissions">Unselect All</flux:button>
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
                                                <flux:button type="button" size="xs" variant="outline" x-on:click="setGroup('{{ $group['key'] }}', true)" wire:click="selectDirectPermissionGroup('{{ $group['key'] }}')">Select All</flux:button>
                                                <flux:button type="button" size="xs" variant="outline" x-on:click="setGroup('{{ $group['key'] }}', false)" wire:click="clearDirectPermissionGroup('{{ $group['key'] }}')">Unselect All</flux:button>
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

                            <span>Save Access</span>
                        </flux:button>
                    </div>
                </form>
            </div>
    </div>

    <div x-show="$wire.showAccountModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Edit user account">
        <div class="grc-modal-shell w-full max-w-xl" x-on:click.stop>
            <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Edit User Account</h3>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Update profile details, department, status, or scholarship position.</p>
            <form wire:submit="saveAccount" class="mt-4 space-y-4">
                <div>
                    <flux:input wire:model="accountName" label="Full name" maxlength="255" required />
                    <flux:error name="accountName" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <flux:input wire:model="accountCode" label="User ID / Code" maxlength="50" required />
                        <flux:error name="accountCode" />
                    </div>
                    <div>
                        <flux:input type="email" wire:model="accountEmail" label="Email" maxlength="255" />
                        <flux:error name="accountEmail" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <flux:select wire:model="accountDepartmentId" label="Department">
                            <option value="">No department</option>
                            @foreach ($departmentOptions as $deptId => $deptName)
                                <option value="{{ $deptId }}">{{ $deptName }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="accountDepartmentId" />
                    </div>
                    <div>
                        <flux:select wire:model="accountStatus" label="Status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </flux:select>
                        <flux:error name="accountStatus" />
                    </div>
                </div>
                @if ($accountIsAdmin)
                    <div>
                        <flux:select wire:model="accountScholarshipPosition" label="Scholarship Position">
                            <option value="">Not assigned</option>
                            <option value="scholar_head">Scholar Head</option>
                            <option value="scholar_assistant">Scholar Assistant</option>
                        </flux:select>
                        <flux:error name="accountScholarshipPosition" />
                    </div>
                @endif
                <div class="flex justify-end gap-2 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="closeAccountModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary">Save Account</flux:button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="$wire.showDeleteUserModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Delete user account">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete User Account</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this account? This action cannot be undone.</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="cancelDeleteUser">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedDeleteUser">Delete</flux:button>
            </div>
        </div>
    </div>

    <div x-show="$wire.showResetUserEmailModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Reset user email">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reset User Email</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">This will clear the user&apos;s verified email and require them to set and verify a new email address on their next login. Continue?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="cancelResetUserEmail">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="proceedResetUserEmail">Reset Email</flux:button>
            </div>
        </div>
    </div>

    <div x-show="$wire.showCreateUserModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Add user">
        <div class="grc-modal-shell w-full max-w-2xl" x-on:click.stop>
            <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Add User</h3>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Create a staff, employee, or admin account using the queueing employee ID format (<code class="font-mono">GRCMMYY-XXX</code>).</p>
            <form wire:submit="createUser" class="mt-4 space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <flux:input wire:model="createFirstName" label="First name" maxlength="255" required />
                        <flux:error name="createFirstName" />
                    </div>
                    <div>
                        <flux:input wire:model="createMiddleName" label="Middle name" maxlength="255" />
                        <flux:error name="createMiddleName" />
                    </div>
                    <div>
                        <flux:input wire:model="createLastName" label="Last name" maxlength="255" required />
                        <flux:error name="createLastName" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <flux:input wire:model="createCode" label="Employee ID" placeholder="GRC1226-001" maxlength="50" required />
                        <p class="mt-1 text-[11px] text-zinc-500 dark:text-zinc-400">Format: <code class="font-mono">GRCMMYY-XXX</code> (e.g., GRC1226-001)</p>
                        <flux:error name="createCode" />
                    </div>
                    <div>
                        <flux:input type="email" wire:model="createEmail" label="Email" maxlength="255" />
                        <flux:error name="createEmail" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <flux:select wire:model.live="createRole" label="Role" required>
                            <option value="">Select role</option>
                            @foreach ($createRoleOptions as $roleValue => $roleLabel)
                                <option value="{{ $roleValue }}">{{ str($roleLabel)->headline() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="createRole" />
                    </div>
                    <div>
                        <flux:select wire:model="createDepartmentId" label="Department">
                            <option value="">No department</option>
                            @foreach ($departmentOptions as $deptId => $deptName)
                                <option value="{{ $deptId }}">{{ $deptName }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="createDepartmentId" />
                    </div>
                    <div>
                        <flux:select wire:model="createStatus" label="Status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </flux:select>
                        <flux:error name="createStatus" />
                    </div>
                </div>
                @if ($createRole === 'admin')
                    <div>
                        <flux:select wire:model="createScholarshipPosition" label="Scholarship Position">
                            <option value="">Not assigned</option>
                            <option value="scholar_head">Scholar Head</option>
                            <option value="scholar_assistant">Scholar Assistant</option>
                        </flux:select>
                        <flux:error name="createScholarshipPosition" />
                    </div>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <flux:input type="password" wire:model="createPassword" label="Password (optional)" autocomplete="new-password" />
                        <p class="mt-1 text-[11px] text-zinc-500 dark:text-zinc-400">Leave blank to auto-generate the default password.</p>
                        <flux:error name="createPassword" />
                    </div>
                    <div>
                        <flux:input type="password" wire:model="createPasswordConfirmation" label="Confirm password" autocomplete="new-password" />
                        <flux:error name="createPasswordConfirmation" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="closeCreateUserModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary">Create User</flux:button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="$wire.showDeleteSelectedUsersModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Delete selected user accounts">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Selected User Accounts</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Delete {{ count($selectedUserIds) }} selected user account(s)? Protected superadmin and your own account are never deleted.</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="cancelDeleteSelectedUsers">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedDeleteSelectedUsers">Delete Selected</flux:button>
            </div>
        </div>
    </div>

    <div x-show="showDiscardChangesModal" x-cloak class="grc-modal-backdrop z-[80]" role="dialog" aria-modal="true" aria-label="Discard unsaved access changes">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Discard Unsaved Changes?</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">You have unsaved role or permission changes. Discard them and close?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showDiscardChangesModal = false">Keep Editing</flux:button>
                <flux:button type="button" variant="danger" x-on:click="showDiscardChangesModal = false; showAccessModal = false; $wire.closeAccessModal()">Discard Changes</flux:button>
            </div>
        </div>
    </div>

    <x-temp-password-modal :password="$generatedPassword" />
</div>


