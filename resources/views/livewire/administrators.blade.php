<div
    x-data="{
        showAdminModal: $wire.entangle('showAdminModal'),
        showDeleteAdministratorModal: $wire.entangle('showDeleteAdministratorModal'),
        showDeleteSelectedAdministratorsModal: $wire.entangle('showDeleteSelectedAdministratorsModal'),
        closeOpenActionMenus() {
            document.querySelectorAll('details.table-action-dropdown[open]').forEach((dropdown) => {
                dropdown.removeAttribute('open');
            });
        },
    }"
    class="space-y-6"
>
    <style>
        .admin-filters {
            display: flex !important;
            flex-direction: column !important;
            gap: 12px !important;
        }

        .admin-filter-search,
        .admin-filter-status,
        .admin-filter-role {
            width: 100% !important;
            height: 40px !important;
        }

        @media (min-width: 768px) {
            .admin-filters {
                flex-direction: row !important;
                align-items: center !important;
            }

            .admin-filter-search {
                flex: 1 1 auto !important;
                min-width: 320px !important;
            }

            .admin-filter-status {
                width: 180px !important;
                flex: 0 0 180px !important;
            }

            .admin-filter-role {
                width: 220px !important;
                flex: 0 0 220px !important;
            }
        }

        .admin-status-badge {
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            border-radius: 6px !important;
            padding: 2px 8px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            line-height: 1.1 !important;
        }

        .admin-status-active {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .admin-status-inactive {
            background: #4f1026 !important;
            color: #fb7185 !important;
        }

        .admin-role-badge {
            border-radius: 6px !important;
            border: 1px solid rgba(56, 189, 248, 0.45) !important;
            background: rgba(56, 189, 248, 0.14) !important;
            color: #7dd3fc !important;
            padding: 2px 8px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            line-height: 1.1 !important;
        }

        :root:not(.dark) .admin-status-active {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .admin-status-inactive {
            background: #ffe4e6 !important;
            color: #9f1239 !important;
        }

        :root:not(.dark) .admin-role-badge {
            background: #dbeafe !important;
            color: #1d4ed8 !important;
        }

    </style>

    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Administrators</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Administrators</h1>
        <div class="flex flex-wrap items-center justify-end gap-2">
            @if ($selectedAdministratorIds !== [])
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-500"
                    x-on:click="showDeleteSelectedAdministratorsModal = true; closeOpenActionMenus()"
                    wire:click="confirmDeleteSelectedAdministrators"
                >
                    Delete Selected ({{ count($selectedAdministratorIds) }})
                </button>
            @endif
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-400"
                x-on:click="showAdminModal = true; closeOpenActionMenus()"
                wire:click="openCreateModal"
            >
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="10" cy="7" r="4" stroke-width="2" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 8h4M21 6v4" />
                </svg>
                New Administrator
            </button>
        </div>
    </div>

    @error('administrator')
        <div class="rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">{{ $message }}</div>
    @enderror

    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Administrator Accounts</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Manage admin, superadmin, and department head records.</p>
        </header>

        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="admin-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search name, code, email"
                    class="admin-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                <x-filter-dropdown
                    model="statusFilter"
                    :value="$statusFilter"
                    containerClass="admin-filter-status"
                    :options="[
                        'all' => 'All Status',
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ]"
                />
                <x-filter-dropdown
                    model="roleFilter"
                    :value="$roleFilter"
                    containerClass="admin-filter-role"
                    :options="collect(['all' => 'All Roles'])->merge(collect($roleOptions)->mapWithKeys(fn ($roleName) => [(string) $roleName => (string) $roleName]))->all()"
                />
            </div>
            <div class="pt-3">
                <button type="button" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800" wire:click="clearFilters">Clear Filters</button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">
                            <input type="checkbox" wire:model.live="selectPage" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                        </th>
                        <th class="px-4 py-3 text-left">Name</th>
                        <th class="px-4 py-3 text-left">Email</th>
                        <th class="px-4 py-3 text-left">Employee ID</th>
                        <th class="px-4 py-3 text-left">Department</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Roles</th>
                        <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($administrators as $administrator)
                        <tr wire:key="administrator-row-{{ $administrator->id }}">
                            <td class="px-4 py-3">
                                <input type="checkbox" value="{{ $administrator->id }}" wire:model.live="selectedAdministratorIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                            </td>
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">{{ $administrator->name }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $administrator->email ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $administrator->user_code }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $administrator->department?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="grc-status-badge {{ $administrator->status === 'active' ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    @if ($administrator->status === 'active')
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                        </svg>
                                        <span>Active</span>
                                    @else
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                        </svg>
                                        <span>Inactive</span>
                                    @endif
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($administrator->roles as $role)
                                        <span class="grc-role-badge">{{ $role->name }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <details class="table-action-dropdown" name="administrator-actions">
                                    <summary class="table-action-trigger">
                                        <span>Actions</span>
                                        <svg class="table-action-trigger-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                        </svg>
                                    </summary>
                                    <div class="table-action-menu">
                                        <a href="{{ route('users.qr.show', $administrator) }}" target="_blank" class="table-action-item table-action-item-success">
                                            <flux:icon.qr-code class="table-action-item-icon" />
                                            QR Code
                                        </a>
                                        <button
                                            type="button"
                                            class="table-action-item table-action-item-info"
                                            x-on:click="showAdminModal = true; closeOpenActionMenus()"
                                            wire:click="openEditModal({{ $administrator->id }})"
                                        >
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit
                                        </button>
                                        <button type="button" class="table-action-item table-action-item-danger" x-on:click="showDeleteAdministratorModal = true; closeOpenActionMenus()" wire:click="confirmDeleteAdministrator({{ $administrator->id }})">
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
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No administrators found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $administrators->links() }}
        </div>
    </section>

    <div x-show="showAdminModal" x-cloak class="fixed inset-0 z-50 bg-zinc-950/55 px-3 py-4 sm:px-4 sm:py-6">
        <div class="mx-auto flex min-h-full w-full max-w-3xl items-center">
            <div class="w-full rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100" >{{ $isEditing ? 'Edit Administrator' : 'Create Administrator' }}</h3>
                    <button type="button" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100" x-on:click="showAdminModal = false" wire:click="closeAdminModal">&times;</button>
                </div>

                <form wire:submit.prevent="saveAdministrator" class="space-y-4 px-5 py-4 sm:px-6">
                    @if (session('generated_password'))
                        <div class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                            <strong>Temporary password:</strong> <code class="font-mono font-bold">{{ session('generated_password') }}</code>
                            <span class="ml-1">Share this with the administrator. They can change it later.</span>
                        </div>
                    @endif
                    <div class="space-y-4">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">First Name</label>
                            <input type="text" wire:model.defer="firstName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('firstName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Middle Name</label>
                            <input type="text" wire:model.defer="middleName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('middleName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Last Name</label>
                            <input type="text" wire:model.defer="lastName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('lastName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Email</label>
                            <input type="email" wire:model.defer="email" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('email') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Employee ID</label>
                            <input type="text" wire:model.defer="userCode" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('userCode') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="relative">
                            <x-form-dropdown
                                label="Department"
                                model="departmentId"
                                :value="$departmentId"
                                :options="['' => 'No Department'] + $departmentOptions"
                            />
                            @error('departmentId') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="relative">
                            <x-form-dropdown
                                label="Status"
                                model="status"
                                :value="$status"
                                :options="[
                                    'active' => 'Active',
                                    'inactive' => 'Inactive',
                                ]"
                            />
                            @error('status') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Roles</p>
                        <div class="mt-2 flex flex-wrap gap-2 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                            @foreach ($roleOptions as $roleId => $roleName)
                                <label class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">
                                    <input type="checkbox" value="{{ $roleId }}" wire:model.defer="selectedRoles" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                                    <span>{{ $roleName }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('selectedRoles') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Password {{ $isEditing ? '(Optional)' : '(Optional - auto-generated if blank)' }}</label>
                            <input type="password" wire:model.defer="password" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('password') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Confirm Password</label>
                            <input type="password" wire:model.defer="password_confirmation" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('password_confirmation') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-zinc-200 px-5 py-4 dark:border-zinc-700 sm:px-6">
                        <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showAdminModal = false" wire:click="closeAdminModal">Cancel</button>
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
                            <span>{{ $isEditing ? 'Update Administrator' : 'Create Administrator' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div x-show="showDeleteAdministratorModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-zinc-950/60 px-4">
            <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Administrator</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this administrator?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showDeleteAdministratorModal = false" wire:click="cancelDeleteAdministrator">Cancel</button>
                    <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedDeleteAdministrator">Delete</button>
                </div>
            </div>
    </div>

    <div x-show="showDeleteSelectedAdministratorsModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-zinc-950/60 px-4">
            <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Selected Administrators</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Delete {{ count($selectedAdministratorIds) }} selected administrators? Current user and `superadmin` accounts are preserved automatically.</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showDeleteSelectedAdministratorsModal = false" wire:click="cancelDeleteSelectedAdministrators">Cancel</button>
                    <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedDeleteSelectedAdministrators">Delete Selected</button>
                </div>
            </div>
    </div>
</div>




