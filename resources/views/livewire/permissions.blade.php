<div
    x-data="{
        showPermissionModal: $wire.entangle('showPermissionModal'),
        showDeletePermissionModal: $wire.entangle('showDeletePermissionModal'),
        showDeleteSelectedPermissionsModal: $wire.entangle('showDeleteSelectedPermissionsModal'),
    }"
    class="flex w-full flex-1 flex-col gap-4 rounded-xl"
>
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

    <div class="admin-page">
        <div class="admin-header">
            <div class="flex flex-wrap items-center gap-2 w-full">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Search permission" size="sm" class="w-full sm:w-[150px]" />
            @if ($selectedPermissionIds !== [])
                <flux:button
                    type="button"
                    size="sm"
                    variant="outline"
                    icon="trash"
                    x-on:click="showDeleteSelectedPermissionsModal = true"
                    wire:click="confirmDeleteSelectedPermissions"
                >
                    Delete Selected ({{ count($selectedPermissionIds) }})
                </flux:button>
            @endif
                <flux:button
                type="button"
                    size="sm"
                    variant="primary"
                    icon="key"
                    x-on:click="showPermissionModal = true"
                    wire:click="openCreateModal"
                >
                    New Permission
                </flux:button>
            </div>
        </div>

        <flux:separator class="mb-6" />

        <section class="admin-card admin-table-panel mt-4" aria-label="Permission List">
            <span class="sr-only">Permission List</span>
            <div class="overflow-x-auto scrollbar-hide">
                <flux:table id="permissions-table" class="min-w-[650px] sm:min-w-0">
                <flux:table.columns>
                        <flux:table.column>
                            <input type="checkbox" wire:model.live="selectPage" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                        </flux:table.column>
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
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($permission->roles as $role)
                                        <span class="grc-tag {{ $permissionRoles[$role->id] ?? 'grc-role-scope-badge' }}">{{ $role->name }}</span>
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

    <div x-show="showPermissionModal" x-cloak class="grc-modal-backdrop z-50">
        <div class="grc-modal-shell max-w-xl">
            <div class="grc-modal-header">
                <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $isEditing ? 'Edit Permission' : 'Create Permission' }}</h3>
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
                <div class="grc-modal-footer">
                    <flux:button type="button" variant="ghost" x-on:click="showPermissionModal = false" wire:click="closePermissionModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary">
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
                        <span>{{ $isEditing ? 'Update Permission' : 'Create Permission' }}</span>
                    </flux:button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showDeletePermissionModal" x-cloak class="grc-modal-backdrop z-[60]">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Permission</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this permission?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showDeletePermissionModal = false" wire:click="cancelDeletePermission">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedDeletePermission">
                    <span>Delete</span>
                </flux:button>
            </div>
        </div>
    </div>

    <div x-show="showDeleteSelectedPermissionsModal" x-cloak class="grc-modal-backdrop z-[60]">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Selected Permissions</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Delete {{ count($selectedPermissionIds) }} selected permissions?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showDeleteSelectedPermissionsModal = false" wire:click="cancelDeleteSelectedPermissions">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedDeleteSelectedPermissions">
                    <span>Delete Selected</span>
                </flux:button>
            </div>
        </div>
    </div>
</div>
