<div
    x-data="{
        showRoleModal: $wire.entangle('showRoleModal'),
        showDeleteRoleModal: $wire.entangle('showDeleteRoleModal'),
        showDeleteSelectedRolesModal: $wire.entangle('showDeleteSelectedRolesModal'),
        selectedPermissions: $wire.entangle('selectedPermissions').live,
        permissionGroups: @js($permissionGroups),
        closeOpenActionMenus() {
            document.querySelectorAll('details.table-action-dropdown[open]').forEach((dropdown) => {
                dropdown.removeAttribute('open');
            });
        },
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
    class="space-y-6"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Roles</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Roles</h1>
        <div class="flex items-center gap-2">
            @if ($selectedRoleIds !== [])
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-500/20 dark:text-rose-300"
                    x-on:click="showDeleteSelectedRolesModal = true; closeOpenActionMenus()"
                    wire:click="confirmDeleteSelectedRoles"
                >
                    Delete Selected ({{ count($selectedRoleIds) }})
                </button>
            @endif
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-400"
                x-on:click="showRoleModal = true; closeOpenActionMenus()"
                wire:click="openCreateModal"
            >
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 12 2 2 4-4" />
                </svg>
                New Role
            </button>
        </div>
    </div>

    @error('role')
        <div class="rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">{{ $message }}</div>
    @enderror

    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Role List</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Manage role definitions and permission bundles.</p>
        </header>

        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search by role or guard"
                class="block w-full max-w-md rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">
                            <input type="checkbox" wire:model.live="selectPage" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                        </th>
                        <th class="px-4 py-3 text-left">Role</th>
                        <th class="px-4 py-3 text-left">Guard</th>
                        <th class="px-4 py-3 text-left">Permissions</th>
                        <th class="px-4 py-3 text-left">Assigned Users</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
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
                        <tr wire:key="role-row-{{ $role->id }}">
                            <td class="px-4 py-3">
                                <input type="checkbox" value="{{ $role->id }}" wire:model.live="selectedRoleIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                            </td>
                            <td class="px-4 py-3">
                                <span class="{{ trim('grc-role-scope-badge '.$roleScopeClass) }}">{{ $role->name }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="grc-guard-badge">{{ $role->guard_name }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($role->permissions as $permission)
                                        <span class="grc-permission-badge">{{ $permission->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">No direct permission</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($role->users as $user)
                                        <span class="rounded bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-800 dark:bg-sky-900/40 dark:text-sky-200">{{ $user->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">No user assigned</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <details class="table-action-dropdown" name="role-actions">
                                    <summary class="table-action-trigger">
                                        <span>Actions</span>
                                        <svg class="table-action-trigger-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                        </svg>
                                    </summary>
                                    <div class="table-action-menu">
                                        <button
                                            type="button"
                                            class="table-action-item table-action-item-info"
                                            x-on:click="showRoleModal = true; closeOpenActionMenus()"
                                            wire:click="openEditModal({{ $role->id }})"
                                        >
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit
                                        </button>
                                        @if ($role->name !== 'superadmin')
                                            <button type="button" class="table-action-item table-action-item-danger" x-on:click="showDeleteRoleModal = true; closeOpenActionMenus()" wire:click="confirmDeleteRole({{ $role->id }})">
                                                <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                                Delete
                                            </button>
                                        @endif
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No roles found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $roles->links() }}
        </div>
    </section>

    <div x-show="showRoleModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/55 px-4">
            <div class="w-full max-w-3xl rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100" >{{ $isEditing ? 'Edit Role' : 'Create Role' }}</h3>
                    <button type="button" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100" x-on:click="showRoleModal = false" wire:click="closeRoleModal">&times;</button>
                </div>

                <form wire:submit.prevent="saveRole" class="space-y-4 px-5 py-4">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Role Name</label>
                            <input type="text" wire:model.defer="name" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Guard</label>
                            <input type="text" wire:model.defer="guardName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('guardName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Permissions</p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Select permission bundles per module or apply everything at once.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="grc-matrix-toolbar-button" x-on:click="setAll(true)" wire:click="selectAllPermissions">Select All</button>
                                <button type="button" class="grc-matrix-toolbar-button" x-on:click="setAll(false)" wire:click="unselectAllPermissions">Unselect All</button>
                            </div>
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
                                            <button type="button" class="grc-matrix-toolbar-button" x-on:click="setGroup('{{ $group['key'] }}', true)" wire:click="selectPermissionGroup('{{ $group['key'] }}')">Select All</button>
                                            <button type="button" class="grc-matrix-toolbar-button" x-on:click="setGroup('{{ $group['key'] }}', false)" wire:click="unselectPermissionGroup('{{ $group['key'] }}')">Unselect All</button>
                                        </div>
                                    </div>
                                    <div class="grid gap-2 px-4 py-4 md:grid-cols-2">
                                        @foreach ($group['permissions'] as $permission)
                                            <label class="grc-permission-option">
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

                    <div class="flex items-center justify-end gap-2">
                        <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showRoleModal = false" wire:click="closeRoleModal">Cancel</button>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-400">
                            @if ($isEditing)
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 20h9" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5Z" />
                                </svg>
                            @else
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14" />
                                </svg>
                            @endif
                            <span>{{ $isEditing ? 'Update Role' : 'Create Role' }}</span>
                        </button>
                    </div>
                </form>
            </div>
    </div>

    <div x-show="showDeleteRoleModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-zinc-950/60 px-4">
            <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Role</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this role?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showDeleteRoleModal = false" wire:click="cancelDeleteRole">Cancel</button>
                    <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedDeleteRole">Delete</button>
                </div>
            </div>
    </div>

    <div x-show="showDeleteSelectedRolesModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-zinc-950/60 px-4">
            <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Selected Roles</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Delete {{ count($selectedRoleIds) }} selected roles? The `superadmin` role will be preserved automatically.</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showDeleteSelectedRolesModal = false" wire:click="cancelDeleteSelectedRoles">Cancel</button>
                    <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedDeleteSelectedRoles">Delete Selected</button>
                </div>
            </div>
    </div>
</div>




