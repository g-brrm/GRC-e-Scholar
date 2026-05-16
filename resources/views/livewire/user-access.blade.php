<div x-data="{
    showAccessModal: $wire.entangle('showAccessModal'),
    closeOpenActionMenus() {
        document.querySelectorAll('details.table-action-dropdown[open]').forEach((dropdown) => {
            dropdown.removeAttribute('open');
        });
    },
}" class="space-y-6">
    <div x-effect="if (showAccessModal) { closeOpenActionMenus(); }"></div>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>User Access</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">User Access</h1>
    </div>

    @error('user')
        <div class="rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">{{ $message }}</div>
    @enderror

    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Access Assignment Matrix</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Update user roles and direct permission grants.</p>
        </header>

        <div class="grid gap-3 border-b border-zinc-200 px-5 py-3 md:grid-cols-3 dark:border-zinc-800">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name, code, email"
                class="rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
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

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">Name</th>
                        <th class="px-4 py-3 text-left">User Code</th>
                        <th class="px-4 py-3 text-left">Email</th>
                        <th class="px-4 py-3 text-left">Department</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Roles</th>
                        <th class="px-4 py-3 text-left">Direct Permissions</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($users as $user)
                        <tr wire:key="access-row-{{ $user->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">{{ $user->name }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $user->user_code ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $user->email ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $user->department?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="grc-status-badge {{ ($user->status ?? 'active') === 'active' ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    @if (($user->status ?? 'active') === 'active')
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                        </svg>
                                    @else
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                        </svg>
                                    @endif
                                    {{ ucfirst($user->status ?? 'active') }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($user->roles as $role)
                                        <span class="grc-role-badge">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">No role</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $user->permissions_count }}</td>
                            <td class="px-4 py-3">
                                <details class="table-action-dropdown" name="user-access-actions">
                                    <summary class="table-action-trigger">
                                        <span>Actions</span>
                                        <svg class="table-action-trigger-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                        </svg>
                                    </summary>
                                    <div class="table-action-menu">
                                        <button type="button" class="table-action-item table-action-item-info" x-on:click="closeOpenActionMenus(); $el.closest('details.table-action-dropdown')?.removeAttribute('open'); showAccessModal = true" wire:click="openEditModal({{ $user->id }})">
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit Access
                                        </button>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $users->links() }}
        </div>
    </section>

    <div x-show="showAccessModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/55 px-4">
            <div class="w-full max-w-6xl rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Edit User Access</h3>
                    <button class="text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100" x-on:click="showAccessModal = false" wire:click="closeAccessModal">&times;</button>
                </div>

                <form wire:submit="saveAccess" class="space-y-4 px-5 py-4">
                    <div class="grid gap-4 rounded-xl border border-zinc-200 p-4 md:grid-cols-2 dark:border-zinc-700">
                        <div>
                            <p class="text-xs uppercase tracking-wide text-zinc-500">Name</p>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $editingUserName }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-zinc-500">User Code</p>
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
                            <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Roles</p>
                            <div class="mt-2 grid max-h-72 gap-2 overflow-auto rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                                @foreach ($roleOptions as $roleId => $roleName)
                                    <label class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-200">
                                        <input type="checkbox" value="{{ $roleId }}" wire:model="selectedRoles" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                                        <span>{{ $roleName }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('selectedRoles') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                            @error('selectedRoles.*') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Direct Permissions</p>
                            <div class="mt-2 grid max-h-72 gap-2 overflow-auto rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                                @foreach ($permissionOptions as $permissionId => $permissionName)
                                    <label class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-200">
                                        <input type="checkbox" value="{{ $permissionId }}" wire:model="selectedPermissions" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                                        <span>{{ $permissionName }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('selectedPermissions.*') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showAccessModal = false" wire:click="closeAccessModal">Cancel</button>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-400">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 12 2 2 4-4" />
                            </svg>
                            <span>Save Access</span>
                        </button>
                    </div>
                </form>
            </div>
    </div>
</div>

