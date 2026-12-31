<div
    x-data="{
        showPermissionModal: $wire.entangle('showPermissionModal'),
        showDeletePermissionModal: $wire.entangle('showDeletePermissionModal'),
        showDeleteSelectedPermissionsModal: $wire.entangle('showDeleteSelectedPermissionsModal'),
    }"
    class="flex w-full flex-1 flex-col gap-4 rounded-xl"
>
    @unless ($embedded)
        <div>
            <flux:breadcrumbs>
                <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Super Admin</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>Permissions</flux:breadcrumbs.item>
            </flux:breadcrumbs>

            <div class="mt-4 flex items-center gap-3">
                <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                    <flux:icon name="key" class="size-5" />
                </div>
                <flux:heading size="xl">Permissions</flux:heading>
            </div>
            <flux:text class="mt-2 max-w-3xl">Control granular system capabilities.</flux:text>
        </div>
    @endunless

    <div class="admin-page min-w-0">
        <section class="admin-card admin-card-pad min-w-0" aria-label="Permission filters">
            <div class="flex items-center justify-between gap-2">
                <div class="admin-filters-label">Filters</div>
                @if (trim($search) !== '')
                    <x-filter-clear-button size="xs" variant="ghost" wire:click="$set('search', '')" />
                @endif
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search permission"
                    aria-label="Search permission"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm sm:max-w-md dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                <flux:button
                    type="button"
                    size="sm"
                    variant="primary"
                    icon="key"
                    wire:click="startCreatePermission"
                >
                    New Permission
                </flux:button>
            </div>
        </section>

        <section class="admin-card admin-table-panel mt-4" aria-label="Permission List">
            <div class="reference-table-toolbar" data-table-selection-toolbar>
                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                        <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select permissions on this page">
                        Select page
                    </label>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedPermissionIds) }} selected</span>
                    @if ($selectedPermissionIds !== [])
                        <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearSelection">Clear Selection</flux:button>
                    @endif
                </div>
                <x-bulk-action-menu
                    :selected-count="count($selectedPermissionIds)"
                    selected-label="permissions"
                    single-selection-message="Select at least one more permission to open bulk actions."
                >
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="shield-check"
                        class="w-full cursor-pointer"
                        wire:click="openBulkAssignRoleModal"
                    >
                        Assign to role
                    </flux:menu.item>
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="shield-exclamation"
                        class="w-full cursor-pointer"
                        wire:click="openBulkRevokeRoleModal"
                    >
                        Revoke from role
                    </flux:menu.item>
                    <flux:menu.separator />
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="trash"
                        class="w-full cursor-pointer text-rose-600"
                        x-on:click="showDeleteSelectedPermissionsModal = true"
                        wire:click="confirmDeleteSelectedPermissions"
                    >
                        Delete selected
                    </flux:menu.item>
                </x-bulk-action-menu>
            </div>
            <span class="sr-only">Permission List</span>
            <div class="overflow-x-auto scrollbar-hide" data-responsive-table="scroll" role="region" aria-label="Permissions table" tabindex="0">
                <flux:table id="permissions-table" class="min-w-[650px] sm:min-w-0">
                <flux:table.columns>
                        <flux:table.column class="w-10"></flux:table.column>
                        <flux:table.column>Permission</flux:table.column>
                        <flux:table.column>Guard</flux:table.column>
                        <flux:table.column>Roles Using This</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($permissions as $permission)
                        @php
                            $permissionRoles = $permission->roles->mapWithKeys(function ($role) {
                                $roleKey = \Illuminate\Support\Str::slug($role->name, '_');
                                $roleClass = match ($roleKey) {
                                    'superadmin' => 'grc-role-scope-badge-superadmin',
                                    'admin' => 'grc-role-scope-badge-admin',
                                    'department_head' => 'grc-role-scope-badge-department_head',
                                    'employee' => 'grc-role-scope-badge-employee',
                                    'student' => 'grc-role-scope-badge-student',
                                    default => '',
                                };

                                return [$role->id => trim('grc-role-scope-badge '.$roleClass)];
                            });
                        @endphp
                        <flux:table.row :key="$permission->id" data-key="{{ $permission->id }}">
                            <flux:table.cell data-col="select" data-column-label="Select">
                                <input type="checkbox" value="{{ $permission->id }}" wire:model.live="selectedPermissionIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                            </flux:table.cell>
                            <flux:table.cell data-col="permission" data-column-label="Permission" class="min-w-0 overflow-hidden">
                                <span class="admin-user-name block truncate">{{ $permission->name }}</span>
                            </flux:table.cell>
                            <flux:table.cell data-col="guard" data-column-label="Guard">
                                <span class="grc-tag grc-guard-badge">{{ $permission->guard_name }}</span>
                            </flux:table.cell>
                            <flux:table.cell data-col="roles" data-column-label="Roles Using This">
                                <div class="flex max-w-[18rem] flex-nowrap gap-1 overflow-hidden" title="{{ $permission->roles->pluck('name')->implode(', ') ?: 'Not attached' }}">
                                    @forelse ($permission->roles as $role)
                                        <span class="grc-tag shrink-0 {{ $permissionRoles[$role->id] ?? 'grc-role-scope-badge' }}">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">Not attached</span>
                                    @endforelse
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" data-column-label="Actions" class="whitespace-nowrap">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item
                                            x-on:click="showPermissionModal = true"
                                            wire:click="openEditModal({{ $permission->id }})"
                                            icon="pencil-square"
                                        >Edit</flux:menu.item>
                                        <flux:menu.item
                                            x-on:click="showDeletePermissionModal = true"
                                            wire:click="confirmDeletePermission({{ $permission->id }})"
                                            icon="trash"
                                            variant="danger"
                                        >Delete</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-0">
                                <x-attendance-empty-state icon="key" title="No permissions found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
                </flux:table>
            </div>

            <x-attendance-pagination
                :paginator="$permissions"
                class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
            />
        </section>
    </div>

    @if ($showPermissionModal)
        <div role="dialog" aria-modal="true" aria-label="{{ $isEditing ? 'Edit Permission' : 'Create Permission' }}" class="mt-4 rounded-xl border border-zinc-200 bg-white shadow-lg dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $isEditing ? 'Edit Permission' : 'Create Permission' }}</h3>
                <flux:button type="button" size="sm" variant="ghost" wire:click="closePermissionModal">Back to list</flux:button>
            </div>

            <form wire:submit.prevent="savePermission" class="space-y-4 px-5 py-4">
                <div>
                    <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Permission Name</label>
                    <input type="text" required maxlength="255" wire:model.defer="name" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    @error('name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Guard</label>
                    <input type="text" required maxlength="255" wire:model.defer="guardName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    @error('guardName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                    <flux:button type="button" variant="filled" wire:click="closePermissionModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="savePermission">
                        <span>{{ $isEditing ? 'Update Permission' : 'Create Permission' }}</span>
                    </flux:button>
                </div>
            </form>
        </div>
    @endif

    @if ($showBulkAssignRoleModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="bulk-assign-perm-role-title" x-on:keydown.escape.window="$wire.cancelBulkAssignRole()" x-on:click.self="$wire.cancelBulkAssignRole()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="bulk-assign-perm-role-title">Assign Permissions to Role ({{ count($selectedPermissionIds) }})</h3>
                <form wire:submit="confirmBulkAssignRole" class="mt-4 space-y-4">
                    <div>
                        <flux:select wire:model="bulkTargetRoleId" label="Target role" required>
                            <option value="">Select role</option>
                            @foreach ($assignableRoles as $roleOpt)
                                <option value="{{ $roleOpt->id }}">{{ $roleOpt->name }}</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelBulkAssignRole">Cancel</flux:button>
                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="confirmBulkAssignRole">Assign to Role</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showBulkRevokeRoleModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="bulk-revoke-perm-role-title" x-on:keydown.escape.window="$wire.cancelBulkRevokeRole()" x-on:click.self="$wire.cancelBulkRevokeRole()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="bulk-revoke-perm-role-title">Revoke Permissions from Role ({{ count($selectedPermissionIds) }})</h3>
                <form wire:submit="confirmBulkRevokeRole" class="mt-4 space-y-4">
                    <div>
                        <flux:select wire:model="bulkTargetRoleId" label="Target role" required>
                            <option value="">Select role</option>
                            @foreach ($assignableRoles as $roleOpt)
                                <option value="{{ $roleOpt->id }}">{{ $roleOpt->name }}</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelBulkRevokeRole">Cancel</flux:button>
                        <flux:button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="confirmBulkRevokeRole">Revoke from Role</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-confirm-modal
        :show="$showDeletePermissionModal"
        title="Delete Permission"
        confirm-label="Delete Permission"
        confirm-action="proceedDeletePermission"
        cancel-action="cancelDeletePermission"
        variant="danger"
    >
        Delete permission <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingDeletePermissionName }}</strong>?
        @if ($pendingDeletePermissionRolesCount > 0)
            Currently attached to <strong class="font-semibold text-amber-500">{{ $pendingDeletePermissionRolesCount }}</strong> role(s).
        @endif
    </x-confirm-modal>

    <x-confirm-modal
        :show="$showDeleteSelectedPermissionsModal"
        title="Delete Selected Permissions"
        confirm-label="Delete Selected"
        confirm-action="proceedDeleteSelectedPermissions"
        cancel-action="cancelDeleteSelectedPermissions"
        variant="danger"
    >
        Delete <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedPermissionIds) }}</strong> selected permission(s)?
    </x-confirm-modal>
</div>
