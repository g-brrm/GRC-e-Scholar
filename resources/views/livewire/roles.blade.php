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

    <div class="admin-page">
        <div class="admin-header">
            <div class="flex flex-wrap items-center gap-2 w-full">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Search by role or guard" size="sm" class="w-full sm:w-[150px]" />

                @if ($selectedRoleIds !== [])
                    <flux:button
                        type="button"
                        size="sm"
                        variant="outline"
                        icon="trash"
                        x-on:click="showDeleteSelectedRolesModal = true"
                        wire:click="confirmDeleteSelectedRoles"
                    >
                        Delete Selected ({{ count($selectedRoleIds) }})
                    </flux:button>
                @endif
                <flux:button
                    type="button"
                    size="sm"
                    variant="primary"
                    icon="plus"
                    x-on:click="showRoleModal = true"
                    wire:click="openCreateModal"
                >
                    New Role
                </flux:button>
            </div>
        </div>

        <flux:separator class="mb-6" />

        @error('role')
            <div class="rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">{{ $message }}</div>
        @enderror

        <section class="admin-card admin-table-panel mt-4" aria-label="Role List">
            <span class="sr-only">Role List</span>
            <div class="overflow-x-auto scrollbar-hide">
                <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column>
                            <input type="checkbox" wire:model.live="selectPage" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                        </flux:table.column>
                        <flux:table.column>Role</flux:table.column>
                        <flux:table.column>Guard</flux:table.column>
                        <flux:table.column>Permissions</flux:table.column>
                        <flux:table.column>Assigned Users</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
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
                            <flux:table.cell>
                                <input type="checkbox" value="{{ $role->id }}" wire:model.live="selectedRoleIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="grc-tag {{ trim('grc-role-scope-badge '.$roleScopeClass) }}">{{ $role->name }}</span>
                                    @if (in_array($role->name, ['scholarship_head', 'scholarship_assistant'], true))
                                        <span class="grc-tag text-amber-700 dark:text-amber-300">Retired</span>
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <span class="grc-tag grc-guard-badge">{{ $role->guard_name }}</span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex max-w-[18rem] flex-nowrap gap-1 overflow-hidden" title="{{ $role->permissions->pluck('name')->implode(', ') ?: 'No direct permission' }}">
                                    @forelse ($role->permissions as $permission)
                                        <span class="grc-tag grc-permission-badge shrink-0">{{ $permission->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">No direct permission</span>
                                    @endforelse
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex max-w-[18rem] flex-nowrap gap-1 overflow-hidden" title="{{ $role->users->pluck('name')->implode(', ') ?: 'No user assigned' }}">
                                    @forelse ($role->users as $user)
                                        <span class="grc-tag shrink-0 rounded bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-800 dark:bg-sky-900/40 dark:text-sky-200">{{ $user->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">No user assigned</span>
                                    @endforelse
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions">
                                @if (in_array($role->name, ['scholarship_head', 'scholarship_assistant'], true))
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Retired role</span>
                                @else
                                    <flux:dropdown position="bottom">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                            <flux:menu.item
                                                x-on:click="showRoleModal = true"
                                                wire:click="openEditModal({{ $role->id }})"
                                                icon="pencil-square"
                                            >Edit</flux:menu.item>
                                            @if ($role->name !== 'superadmin')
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

                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Permissions</p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Select permission bundles per module or apply everything at once.</p>
                            </div>
                            <div class="flex items-center gap-2">
                    <flux:button type="button" size="xs" variant="outline" x-on:click="setAll(true)" wire:click="selectAllPermissions">Select All</flux:button>
                    <flux:button type="button" size="xs" variant="outline" x-on:click="setAll(false)" wire:click="unselectAllPermissions">Unselect All</flux:button>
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
                                                <flux:button type="button" size="xs" variant="outline" x-on:click="setGroup('{{ $group['key'] }}', true)" wire:click="selectPermissionGroup('{{ $group['key'] }}')">Select All</flux:button>
                                                <flux:button type="button" size="xs" variant="outline" x-on:click="setGroup('{{ $group['key'] }}', false)" wire:click="unselectPermissionGroup('{{ $group['key'] }}')">Unselect All</flux:button>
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

    <div x-show="showDeleteRoleModal" x-cloak class="grc-modal-backdrop z-[60]">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Role</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this role?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showDeleteRoleModal = false" wire:click="cancelDeleteRole">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedDeleteRole">
                    <span>Delete</span>
                </flux:button>
                </div>
            </div>
    </div>

    <div x-show="showDeleteSelectedRolesModal" x-cloak class="grc-modal-backdrop z-[60]">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Selected Roles</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Delete {{ count($selectedRoleIds) }} selected roles? The `superadmin` role will be preserved automatically.</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showDeleteSelectedRolesModal = false" wire:click="cancelDeleteSelectedRoles">Cancel</flux:button>
                    <flux:button type="button" variant="danger" wire:click="proceedDeleteSelectedRoles">
                        <span>Delete Selected</span>
                    </flux:button>
                </div>
            </div>
    </div>
</div>




