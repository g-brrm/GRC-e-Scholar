<div
    x-data="{
        showPermissionModal: $wire.entangle('showPermissionModal'),
        showDeletePermissionModal: $wire.entangle('showDeletePermissionModal'),
        showDeleteSelectedPermissionsModal: $wire.entangle('showDeleteSelectedPermissionsModal'),
        closeOpenActionMenus() {
            document.querySelectorAll('details.table-action-dropdown[open]').forEach((dropdown) => {
                dropdown.removeAttribute('open');
            });
        },
    }"
    class="space-y-6"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Permissions</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Permissions</h1>
        <div class="flex items-center gap-2">
            @if ($selectedPermissionIds !== [])
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-500/20 dark:text-rose-300"
                    x-on:click="showDeleteSelectedPermissionsModal = true; closeOpenActionMenus()"
                    wire:click="confirmDeleteSelectedPermissions"
                >
                    Delete Selected ({{ count($selectedPermissionIds) }})
                </button>
            @endif
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-400"
                x-on:click="showPermissionModal = true; closeOpenActionMenus()"
                wire:click="openCreateModal"
            >
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                </svg>
                New Permission
            </button>
        </div>
    </div>

    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Permission List</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Control granular system capabilities.</p>
        </header>

        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search permission"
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
                        <th class="px-4 py-3 text-left">Permission</th>
                        <th class="px-4 py-3 text-left">Guard</th>
                        <th class="px-4 py-3 text-left">Roles Using This</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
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
                        <tr wire:key="permission-row-{{ $permission->id }}">
                            <td class="px-4 py-3">
                                <input type="checkbox" value="{{ $permission->id }}" wire:model.live="selectedPermissionIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                            </td>
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">{{ $permission->name }}</td>
                            <td class="px-4 py-3">
                                <span class="grc-guard-badge">{{ $permission->guard_name }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($permission->roles as $role)
                                        <span class="{{ $permissionRoles[$role->id] ?? 'grc-role-scope-badge' }}">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">Not attached</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <details class="table-action-dropdown" name="permission-actions">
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
                                            x-on:click="showPermissionModal = true; closeOpenActionMenus()"
                                            wire:click="openEditModal({{ $permission->id }})"
                                        >
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit
                                        </button>
                                        <button type="button" class="table-action-item table-action-item-danger" x-on:click="showDeletePermissionModal = true; closeOpenActionMenus()" wire:click="confirmDeletePermission({{ $permission->id }})">
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Delete
                                        </button>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No permissions found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $permissions->links() }}
        </div>
    </section>

    <div x-show="showPermissionModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/55 px-4">
        <div class="w-full max-w-xl rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $isEditing ? 'Edit Permission' : 'Create Permission' }}</h3>
                <button type="button" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100" x-on:click="showPermissionModal = false" wire:click="closePermissionModal">&times;</button>
            </div>

            <form wire:submit.prevent="savePermission" class="space-y-4 px-5 py-4">
                <div>
                    <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Permission Name</label>
                    <input type="text" wire:model.defer="name" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    @error('name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Guard</label>
                    <input type="text" wire:model.defer="guardName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    @error('guardName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showPermissionModal = false" wire:click="closePermissionModal">Cancel</button>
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
                        <span>{{ $isEditing ? 'Update Permission' : 'Create Permission' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showDeletePermissionModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-zinc-950/60 px-4">
        <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Permission</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this permission?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showDeletePermissionModal = false" wire:click="cancelDeletePermission">Cancel</button>
                <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedDeletePermission">Delete</button>
            </div>
        </div>
    </div>

    <div x-show="showDeleteSelectedPermissionsModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-zinc-950/60 px-4">
        <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Selected Permissions</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Delete {{ count($selectedPermissionIds) }} selected permissions?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showDeleteSelectedPermissionsModal = false" wire:click="cancelDeleteSelectedPermissions">Cancel</button>
                <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedDeleteSelectedPermissions">Delete Selected</button>
            </div>
        </div>
    </div>
</div>
