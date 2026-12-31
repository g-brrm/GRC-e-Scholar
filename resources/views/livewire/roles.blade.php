<div
    x-data="{
        showRoleModal: $wire.entangle('showRoleModal'),
        showDeleteRoleModal: $wire.entangle('showDeleteRoleModal'),
        showDeleteSelectedRolesModal: $wire.entangle('showDeleteSelectedRolesModal'),
        selectedPermissions: $wire.entangle('selectedPermissions').live,
        permissionGroups: @js($permissionGroups),
        normalizeSelection() {
            this.selectedPermissions = [...new Set((this.selectedPermissions ?? []).map((value) => Number(value)).filter((value) => value > 0))];
        },
        groupIds(groupKey) {
            return (this.permissionGroups.find((group) => group.key === groupKey)?.ids ?? []).map((value) => Number(value));
        },
        isChecked(permissionId) {
            return (this.selectedPermissions ?? []).map((value) => Number(value)).includes(Number(permissionId));
        },
        isGroupFullySelected(groupKey) {
            const ids = this.groupIds(groupKey);

            return ids.length > 0 && ids.every((permissionId) => this.isChecked(permissionId));
        },
        setGroup(groupKey, shouldSelect) {
            const ids = this.groupIds(groupKey);
            const selected = new Set((this.selectedPermissions ?? []).map((value) => Number(value)));

            ids.forEach((permissionId) => {
                if (shouldSelect) {
                    selected.add(permissionId);
                } else {
                    selected.delete(permissionId);
                }
            });

            this.selectedPermissions = [...selected];
            this.normalizeSelection();
        },
        setAll(shouldSelect) {
            if (! shouldSelect) {
                this.selectedPermissions = [];

                return;
            }

            this.selectedPermissions = this.permissionGroups.flatMap((group) => group.ids.map((value) => Number(value)));
            this.normalizeSelection();
        },
        selectedCount(groupKey = null) {
            if (groupKey === null) {
                return (this.selectedPermissions ?? []).length;
            }

            return this.groupIds(groupKey).filter((permissionId) => this.isChecked(permissionId)).length;
        },
    }"
    class="flex w-full flex-1 flex-col gap-4 rounded-xl"
>
    @unless ($embedded)
        <div>
            <flux:breadcrumbs>
                <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Super Admin</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>Roles</flux:breadcrumbs.item>
            </flux:breadcrumbs>

            <div class="mt-4 flex items-center gap-3">
                <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                    <flux:icon name="user-group" class="size-5" />
                </div>
                <flux:heading size="xl">Roles</flux:heading>
            </div>
            <flux:text class="mt-2 max-w-3xl">Manage role definitions and permission bundles.</flux:text>
        </div>
    @endunless

    <div class="admin-page min-w-0">
        @error('role')
            <div class="mb-4 rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">{{ $message }}</div>
        @enderror

        <section class="admin-card admin-card-pad min-w-0" aria-label="Role filters">
            <div class="flex items-center justify-between gap-2">
                <div class="admin-filters-label">Filters</div>
                @if ($this->hasActiveFilters())
                    <x-filter-clear-button size="xs" variant="ghost" wire:click="clearFilters" />
                @endif
            </div>
            <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search by role or guard"
                    aria-label="Search by role or guard"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                <select wire:model.live="typeFilter" aria-label="Filter by role type" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="all">All role types</option>
                    <option value="primary">Primary roles</option>
                    <option value="custom">Custom roles</option>
                    <option value="retired">Retired roles</option>
                </select>
                <select wire:model.live="assignmentFilter" aria-label="Filter by user assignment" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="all">All assignments</option>
                    <option value="assigned">With assigned users</option>
                    <option value="unassigned">No assigned users</option>
                </select>
                <select wire:model.live="permissionFilter" aria-label="Filter by permissions" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="all">All permissions</option>
                    <option value="with">With permissions</option>
                    <option value="without">No permissions</option>
                </select>
            </div>
        </section>

        <section class="admin-card admin-table-panel mt-4" aria-label="Role List">
            <div class="reference-table-toolbar" data-table-selection-toolbar>
                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                        <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select roles on this page">
                        Select page
                    </label>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedRoleIds) }} selected</span>
                    @if ($selectedRoleIds !== [])
                        <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearSelection">Clear Selection</flux:button>
                    @endif
                </div>
                <x-bulk-action-menu
                    :selected-count="count($selectedRoleIds)"
                    selected-label="roles"
                    single-selection-message="Select at least one more role to open bulk actions."
                >
                    <flux:menu.item as="button" type="button" icon="shield-check" class="w-full cursor-pointer" wire:click="openBulkPermissionModal('grant')">Grant permission</flux:menu.item>
                    <flux:menu.item as="button" type="button" icon="shield-exclamation" class="w-full cursor-pointer" wire:click="openBulkPermissionModal('revoke')">Revoke permission</flux:menu.item>
                    <flux:menu.item as="button" type="button" icon="arrow-down-tray" class="w-full cursor-pointer" wire:click="exportSelectedRbacMatrix" wire:loading.attr="disabled" wire:target="exportSelectedRbacMatrix">Export selected RBAC matrix</flux:menu.item>
                    <flux:menu.separator />
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="trash"
                        class="w-full cursor-pointer text-rose-600"
                        x-on:click="showDeleteSelectedRolesModal = true"
                        wire:click="confirmDeleteSelectedRoles"
                    >
                        Delete selected
                    </flux:menu.item>
                </x-bulk-action-menu>
            </div>
            @error('bulk')
                <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
            @enderror
            <span class="sr-only">Role List</span>
            <div class="overflow-x-auto scrollbar-hide" data-responsive-table="scroll" role="region" aria-label="Roles table" tabindex="0">
                <flux:table class="min-w-full !table-fixed text-sm" data-role-table>
                <flux:table.columns>
                        <flux:table.column data-col="select" class="w-14 [&>div]:!justify-start"></flux:table.column>
                        <flux:table.column data-col="role" class="w-64 [&>div]:!justify-start">Role</flux:table.column>
                        <flux:table.column data-col="guard" class="w-24 [&>div]:!justify-start">Guard</flux:table.column>
                        <flux:table.column data-col="permissions" class="w-[24rem] [&>div]:!justify-start">Permissions</flux:table.column>
                        <flux:table.column data-col="assigned-users" class="w-[24rem] [&>div]:!justify-start">Assigned Users</flux:table.column>
                        <flux:table.column data-col="actions" class="w-36 [&>div]:!justify-start">Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($roles as $role)
                        @php
                            $roleKey = \Illuminate\Support\Str::slug($role->name, '_');
                            $roleScopeClass = match ($roleKey) {
                                'superadmin' => 'grc-role-scope-badge-superadmin',
                                'admin' => 'grc-role-scope-badge-admin',
                                'department_head' => 'grc-role-scope-badge-department_head',
                                'employee' => 'grc-role-scope-badge-employee',
                                'student' => 'grc-role-scope-badge-student',
                                default => '',
                            };
                        @endphp
                        <flux:table.row wire:key="role-row-{{ $role->id }}">
                            @php
                                $isCorePrimaryRole = in_array($role->name, \App\Services\PrimaryRoleService::PRIMARY_ROLES, true);
                                $isProtectedRole = $isCorePrimaryRole || in_array($role->name, ['scholarship_head', 'scholarship_assistant'], true);
                            @endphp
                            <flux:table.cell data-col="select" class="w-14">
                                <input
                                    type="checkbox"
                                    value="{{ $role->id }}"
                                    wire:model.live="selectedRoleIds"
                                    @disabled($isProtectedRole)
                                    aria-label="Select {{ $role->name }}"
                                    class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500 disabled:opacity-40"
                                >
                            </flux:table.cell>
                            <flux:table.cell data-col="role">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="grc-tag {{ trim('grc-role-scope-badge '.$roleScopeClass) }}">{{ $role->name }}</span>
                                    @if (in_array($role->name, ['scholarship_head', 'scholarship_assistant'], true))
                                        <span class="grc-tag text-amber-700 dark:text-amber-300">Retired</span>
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="guard">
                                <span class="grc-tag grc-guard-badge">{{ $role->guard_name }}</span>
                            </flux:table.cell>
                            <flux:table.cell data-col="permissions">
                                <div class="flex max-w-[18rem] flex-nowrap gap-1 overflow-hidden" title="{{ $role->permissions->pluck('name')->implode(', ') ?: 'No direct permission' }}">
                                    @forelse ($role->permissions as $permission)
                                        <span class="grc-tag grc-permission-badge shrink-0">{{ $permission->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">No direct permission</span>
                                    @endforelse
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="assigned-users">
                                @php
                                    $assignedUsers = $role->users;
                                    $assignedCount = $assignedUsers->count();
                                    $assignedPreview = $assignedUsers->take(3);
                                    $assignedTitle = $assignedCount > 20
                                        ? number_format($assignedCount).' users assigned'
                                        : ($assignedUsers->pluck('name')->implode(', ') ?: 'No user assigned');
                                @endphp
                                <div class="flex max-w-[18rem] flex-nowrap items-center gap-1 overflow-hidden" title="{{ $assignedTitle }}">
                                    @forelse ($assignedPreview as $user)
                                        <span class="grc-tag shrink-0 rounded bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-800 dark:bg-sky-900/40 dark:text-sky-200">{{ $user->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">No user assigned</span>
                                    @endforelse
                                    @if ($assignedCount > 3)
                                        <span class="grc-tag shrink-0 rounded bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">+{{ number_format($assignedCount - 3) }} more</span>
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions">
                                @if (in_array($role->name, ['scholarship_head', 'scholarship_assistant'], true))
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Retired role</span>
                                @elseif ($role->name === 'superadmin')
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Protected</span>
                                @else
                                    <flux:dropdown position="bottom">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                            <flux:menu.item
                                                x-on:click="showRoleModal = true"
                                                wire:click="openEditModal({{ $role->id }})"
                                                icon="pencil-square"
                                            >Edit</flux:menu.item>
                                            @if (! $isCorePrimaryRole)
                                            <flux:menu.item
                                                x-on:click="showDeleteRoleModal = true"
                                                wire:click="confirmDeleteRole({{ $role->id }})"
                                                icon="trash"
                                                variant="danger"
                                            >Delete</flux:menu.item>
                                            @endif
                                        </flux:menu>
                                    </flux:dropdown>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state icon="shield-check" title="No roles found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
                </flux:table>
            </div>

        <x-attendance-pagination
            :paginator="$roles"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
        </section>
    </div>

    <div x-show="showRoleModal" x-cloak class="grc-modal-backdrop z-50">
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="roleModalTitle"
                class="grc-modal-shell flex max-h-[calc(100dvh-2rem)] w-full max-w-4xl flex-col overflow-hidden"
            >
                <div class="grc-modal-header shrink-0">
                    <div class="min-w-0">
                        <h3 id="roleModalTitle" class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $isEditing ? 'Edit Role' : 'Create Role' }}</h3>
                        <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">Configure role details and permission access.</p>
                    </div>
                </div>

                <form wire:submit.prevent="saveRole" class="flex min-h-0 flex-1 flex-col">
                    <div data-role-modal-body="true" class="grc-modal-body min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Role Name</label>
                            <input type="text" required maxlength="255" wire:model.defer="name" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Guard</label>
                            <input type="text" required maxlength="255" wire:model.defer="guardName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('guardName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div x-data="{ permSearch: '' }">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Permissions</p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Select permission bundles per module or apply everything at once.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <flux:button type="button" size="xs" variant="outline" x-on:click="setAll(true)">Select All</flux:button>
                                <flux:button type="button" size="xs" variant="outline" x-on:click="setAll(false)">Unselect All</flux:button>
                            </div>
                        </div>

                        <div class="mt-3">
                            <input
                                type="search"
                                x-model="permSearch"
                                placeholder="Filter permissions by name..."
                                aria-label="Filter permissions by name"
                                class="min-h-9 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                            >
                        </div>

                        <div class="mt-3 space-y-3">
                            @forelse ($permissionGroups as $group)
                                <section class="grc-permission-group-card">
                                    <div class="flex flex-col gap-3 border-b border-zinc-200 px-4 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $group['label'] }}</p>
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                                <span x-text="selectedCount('{{ $group['key'] }}')"></span> / {{ count($group['ids']) }} selected
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <flux:button type="button" size="xs" variant="outline" x-on:click="setGroup('{{ $group['key'] }}', true)">Select All</flux:button>
                                            <flux:button type="button" size="xs" variant="outline" x-on:click="setGroup('{{ $group['key'] }}', false)">Unselect All</flux:button>
                                        </div>
                                    </div>
                                    <div class="grid gap-2 px-4 py-4 md:grid-cols-2">
                                        @foreach ($group['permissions'] as $permission)
                                            <label
                                                class="grc-permission-option"
                                                x-show="permSearch.trim() === '' || {{ Js::from(strtolower($permission['name'])) }}.includes(permSearch.trim().toLowerCase())"
                                            >
                                                <input
                                                    type="checkbox"
                                                    value="{{ $permission['id'] }}"
                                                    x-model="selectedPermissions"
                                                    x-on:change="normalizeSelection()"
                                                    class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500"
                                                >
                                                <span>{{ $permission['name'] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </section>
                            @empty
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">No permission defined yet.</p>
                            @endforelse
                        </div>
                        @error('selectedPermissions.*') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    </div>

                    <div data-role-modal-footer="true" class="grc-modal-footer shrink-0">
                        <flux:button type="button" variant="ghost" x-on:click="showRoleModal = false" wire:click="closeRoleModal">Cancel</flux:button>
                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveRole">
                            <span>{{ $isEditing ? 'Update Role' : 'Create Role' }}</span>
                        </flux:button>
                    </div>
                </form>
            </div>
    </div>

    @if ($showBulkPermissionModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="bulk-role-perm-title" x-on:keydown.escape.window="$wire.cancelBulkPermission()" x-on:click.self="$wire.cancelBulkPermission()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="bulk-role-perm-title">{{ $bulkPermissionMode === 'revoke' ? 'Revoke Permission from Roles' : 'Grant Permission to Roles' }} ({{ count($selectedRoleIds) }})</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Superadmin and retired legacy roles are skipped automatically.</p>
                <form wire:submit="confirmBulkPermission" class="mt-4 space-y-4">
                    <div>
                        <flux:select wire:model="bulkPermissionId" label="Permission" required>
                            <option value="">Select permission</option>
                            @foreach ($permissionOptions as $permId => $permName)
                                <option value="{{ $permId }}">{{ $permName }}</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelBulkPermission">Cancel</flux:button>
                        <flux:button type="submit" :variant="$bulkPermissionMode === 'revoke' ? 'danger' : 'primary'" wire:loading.attr="disabled" wire:target="confirmBulkPermission">
                            {{ $bulkPermissionMode === 'revoke' ? 'Revoke Permission' : 'Grant Permission' }}
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-confirm-modal
        :show="$showDeleteRoleModal"
        title="Delete Role"
        confirm-label="Delete Role"
        confirm-action="proceedDeleteRole"
        cancel-action="cancelDeleteRole"
        variant="danger"
    >
        Delete role <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingDeleteRoleName }}</strong>?
        @if ($pendingDeleteRoleUsersCount > 0)
            Currently assigned to <strong class="font-semibold text-amber-500">{{ $pendingDeleteRoleUsersCount }}</strong> user(s).
        @endif
    </x-confirm-modal>

    <x-confirm-modal
        :show="$showDeleteSelectedRolesModal"
        title="Delete Selected Roles"
        confirm-label="Delete Selected"
        confirm-action="proceedDeleteSelectedRoles"
        cancel-action="cancelDeleteSelectedRoles"
        variant="danger"
    >
        Delete <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedRoleIds) }}</strong> selected role(s)? Protected and retired system roles are preserved automatically.
    </x-confirm-modal>
</div>
