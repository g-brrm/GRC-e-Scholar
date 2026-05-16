<div
    x-data="{
        showUserModal: $wire.entangle('showUserModal'),
        showImportModal: $wire.entangle('showImportModal'),
        showDeleteUserModal: $wire.entangle('showDeleteUserModal'),
        closeOpenActionMenus() {
            document.querySelectorAll('details.table-action-dropdown[open]').forEach((dropdown) => {
                dropdown.removeAttribute('open');
            });
        },
    }"
    class="space-y-6"
>
    <div x-effect="if (showUserModal || showImportModal || showDeleteUserModal) { closeOpenActionMenus(); }"></div>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>{{ $moduleTitle }}</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $moduleTitle }}</h1>
        <div class="w-full space-y-2 sm:w-auto sm:space-y-0">
            <div class="grid w-full grid-cols-1 gap-2 min-[460px]:grid-cols-2 sm:flex sm:w-auto sm:flex-wrap sm:justify-end">
                <button
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-400 sm:w-auto"
                    x-on:click="closeOpenActionMenus(); $el.closest('details.table-action-dropdown')?.removeAttribute('open'); showUserModal = true"
                    wire:click="openCreateModal"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 7.5v6m3-3h-6" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19.5v-.75a4.5 4.5 0 0 0-9 0v.75" />
                        <circle cx="10.5" cy="8.25" r="3" stroke-width="1.8" />
                    </svg>
                    Add {{ rtrim($moduleTitle, 's') }}
                </button>
                <button
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-400 sm:w-auto"
                    x-on:click="closeOpenActionMenus(); $el.closest('details.table-action-dropdown')?.removeAttribute('open'); showImportModal = true"
                    wire:click="importUsers"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v12m0 0 4-4m-4 4-4-4" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5" />
                    </svg>
                    Import {{ $moduleTitle }}
                </button>
            </div>

            <div class="grid w-full grid-cols-1 gap-2 min-[460px]:grid-cols-2 sm:flex sm:w-auto sm:flex-wrap sm:justify-end sm:pt-2">
                <button
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-700 transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:hover:border-zinc-600 sm:w-auto"
                    wire:click="showLatestImportStatus"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12a9 9 0 0 1 15.3-6.3L21 8.4" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 3v5.4h-5.4" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12a9 9 0 0 1-15.3 6.3L3 15.6" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21v-5.4h5.4" />
                    </svg>
                    Latest Import Status
                </button>
                <button
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-700 transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:hover:border-zinc-600 sm:w-auto"
                    wire:click="downloadTemplate"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v12m0 0 3.75-3.75M12 15l-3.75-3.75" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5" />
                    </svg>
                    Download Template
                </button>
                <button
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-700 transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:hover:border-zinc-600 sm:w-auto"
                    wire:click="downloadGuide"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 19.5V6.75" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 6.75c1.2-.9 2.55-1.35 4.05-1.35 1.5 0 2.9.45 4.2 1.35 1.3-.9 2.7-1.35 4.2-1.35 1.5 0 2.85.45 4.05 1.35V19.5c-1.2-.9-2.55-1.35-4.05-1.35-1.5 0-2.9.45-4.2 1.35-1.3-.9-2.7-1.35-4.2-1.35-1.5 0-2.85.45-4.05 1.35V6.75Z" />
                    </svg>
                    Download Guide
                </button>
            </div>
        </div>
    </div>

    @if ($toolbarMessage !== '')
        <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-400/45 bg-amber-500/10 px-4 py-2 text-sm text-amber-200">
            <span>{{ $toolbarMessage }}</span>
            <button type="button" class="font-semibold text-amber-100 hover:text-white" wire:click="dismissToolbarMessage">Dismiss</button>
        </div>
    @endif

    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $moduleTitle }} List</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Manage {{ strtolower($moduleTitle) }} records and term membership.</p>
        </header>

        <div class="grid gap-3 border-b border-zinc-200 px-5 py-3 md:grid-cols-4 dark:border-zinc-800">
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
                model="departmentFilter"
                :value="$departmentFilter"
                :options="collect(['all' => 'All Departments'])->merge($departmentOptions)->all()"
            />
            <x-filter-dropdown
                model="termScope"
                :value="$termScope"
                :options="$academicTermOptions"
            />
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">Name</th>
                        <th class="px-4 py-3 text-left">Email</th>
                        <th class="px-4 py-3 text-left">User Code</th>
                        <th class="px-4 py-3 text-left">Department</th>
                        <th class="px-4 py-3 text-left">Academic Term Added</th>
                        <th class="px-4 py-3 text-left">Academic Term History</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right uppercase tracking-wide">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($records as $record)
                        <tr wire:key="{{ $roleName }}-row-{{ $record->id }}">
                            <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">{{ $record->name }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $record->email ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $record->user_code }}</td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $record->department?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="grc-academic-term-badge">
                                    {{ $record->addedAcademicTerm?->label ?? '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">
                                {{ $record->academicTerms->sortByDesc('academic_year_start')->map(fn ($term) => $term->label)->join(', ') ?: '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="grc-status-badge {{ $record->status === 'active' ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    @if ($record->status === 'active')
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                        </svg>
                                    @else
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                        </svg>
                                    @endif
                                    {{ ucfirst($record->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <details class="table-action-dropdown" name="managed-user-actions">
                                    <summary class="table-action-trigger">
                                        <span>Actions</span>
                                        <svg class="table-action-trigger-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                        </svg>
                                    </summary>
                                    <div class="table-action-menu">
                                        <a href="{{ route('users.qr.show', $record) }}" target="_blank" class="table-action-item table-action-item-success">
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <rect x="3.5" y="3.5" width="17" height="17" rx="3.2" stroke-width="1.7" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M7 7h2.5v2.5H7zM14.5 7h2.5v2.5h-2.5zM7 14.5h2.5V17H7z" />
                                                <circle cx="15.75" cy="15.15" r="1.15" stroke-width="1.6" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M13.9 18.1c.45-1.05 1.2-1.65 1.85-1.65s1.4.6 1.85 1.65" />
                                            </svg>
                                            QR Code
                                        </a>
                                        <button type="button" class="table-action-item table-action-item-info" x-on:click="closeOpenActionMenus(); $el.closest('details.table-action-dropdown')?.removeAttribute('open'); showUserModal = true" wire:click="openEditModal({{ $record->id }})">
                                            <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit
                                        </button>
                                        <button type="button" class="table-action-item table-action-item-danger" x-on:click="closeOpenActionMenus(); $el.closest('details.table-action-dropdown')?.removeAttribute('open'); showDeleteUserModal = true" wire:click="confirmDeleteUser({{ $record->id }})">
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
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
            {{ $records->links() }}
        </div>
    </section>

    <div x-show="showUserModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-zinc-950/55 px-3 py-4 sm:px-4 sm:py-6">
        <div class="mx-auto flex min-h-full w-full max-w-3xl items-center">
            <div class="w-full rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <div class="sticky top-0 z-10 flex items-center justify-between border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $isEditing ? 'Edit '.rtrim($moduleTitle, 's') : 'Create '.rtrim($moduleTitle, 's') }}</h3>
                    <button class="text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100" x-on:click="showUserModal = false" wire:click="closeUserModal">&times;</button>
                </div>

                <form wire:submit="saveUser" class="flex max-h-[calc(100vh-8rem)] flex-col">
                    <div class="space-y-4 overflow-y-auto px-5 py-4 sm:px-6">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">First Name</label>
                            <input type="text" wire:model="firstName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('firstName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Middle Name</label>
                            <input type="text" wire:model="middleName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('middleName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Last Name</label>
                            <input type="text" wire:model="lastName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('lastName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Email</label>
                            <input type="email" wire:model="email" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('email') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">User Code</label>
                            <input type="text" wire:model="userCode" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('userCode') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Department</label>
                            <x-filter-dropdown
                                model="departmentId"
                                :value="$departmentId"
                                containerClass="mt-1"
                                :options="['' => 'No Department'] + $departmentOptions"
                            />
                            @error('departmentId') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Added In Academic Term</label>
                            <x-filter-dropdown
                                model="addedAcademicTermId"
                                :value="$addedAcademicTermId"
                                containerClass="mt-1"
                                :options="['' => 'No Academic Term'] + collect($academicTermOptions)
                                    ->filter(fn ($scopeLabel, $scopeValue) => str_starts_with((string) $scopeValue, 'term:'))
                                    ->mapWithKeys(fn ($scopeLabel, $scopeValue) => [
                                        (string) str_replace('term:', '', (string) $scopeValue) => (string) $scopeLabel,
                                    ])
                                    ->all()"
                            />
                            @error('addedAcademicTermId') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Status</label>
                            <x-filter-dropdown
                                model="status"
                                :value="$status"
                                containerClass="mt-1"
                                :options="[
                                    'active' => 'Active',
                                    'inactive' => 'Inactive',
                                ]"
                            />
                            @error('status') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Password {{ $isEditing ? '(Optional)' : '(Optional - auto-generated if blank)' }}</label>
                            <input type="password" wire:model="password" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('password') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Confirm Password</label>
                            <input type="password" wire:model="password_confirmation" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('password_confirmation') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    </div>

                    <div class="sticky bottom-0 flex items-center justify-end gap-2 border-t border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-900 sm:px-6">
                        <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showUserModal = false" wire:click="closeUserModal">Cancel</button>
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
                            <span>{{ $isEditing ? 'Update' : 'Create' }} {{ rtrim($moduleTitle, 's') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div x-show="showImportModal" x-cloak class="fixed inset-0 z-[65] flex items-center justify-center bg-zinc-950/60 px-4">
            <div class="w-full max-w-2xl rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Import {{ $moduleTitle }}</h3>
                    <button class="text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100" x-on:click="showImportModal = false" wire:click="closeImportModal">&times;</button>
                </div>

                <form wire:submit="processImport" class="space-y-4 px-5 py-4">
                    <p class="text-sm text-zinc-600 dark:text-zinc-300">
                        Upload CSV with required columns: <strong>first_name</strong>, <strong>last_name</strong>, <strong>user_code</strong>.
                        Optional: middle_name, email, department, status, password.
                    </p>

                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">CSV File</label>
                        <input
                            type="file"
                            wire:model="importFile"
                            accept=".csv,.txt,text/csv"
                            class="mt-1 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        >
                        @error('importFile') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showImportModal = false" wire:click="closeImportModal">Cancel</button>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-400">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v12m0 0 4-4m-4 4-4-4" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5" />
                            </svg>
                            Run Import
                        </button>
                    </div>
                </form>
            </div>
    </div>

    <div x-show="showDeleteUserModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-zinc-950/60 px-4">
            <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete {{ rtrim($moduleTitle, 's') }}</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this {{ strtolower(rtrim($moduleTitle, 's')) }}?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showDeleteUserModal = false" wire:click="cancelDeleteUser">Cancel</button>
                    <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedDeleteUser">Delete</button>
                </div>
            </div>
    </div>
</div>

