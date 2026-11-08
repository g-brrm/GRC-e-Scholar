<div
x-data="{
        showUserModal: $wire.entangle('showUserModal'),
        showImportModal: $wire.entangle('showImportModal'),
        showDeleteUserModal: $wire.entangle('showDeleteUserModal'),
        showResetUserPasswordModal: $wire.entangle('showResetUserPasswordModal'),
        showDeleteSelectedUsersModal: $wire.entangle('showDeleteSelectedUsersModal'),
        showImportProgressModal: $wire.entangle('showImportProgressModal'),
    }"
    class="admin-page"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>{{ $moduleTitle }}</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">List</span>
    </div>

    @if (session('generated_password'))
        <div class="rounded-xl border border-emerald-400/45 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
            <strong>Temporary password:</strong>
            <code class="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 font-mono font-bold dark:bg-emerald-950/60">{{ session('generated_password') }}</code>
            <span class="ml-1">Share it securely. It will not be shown again.</span>
        </div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $moduleTitle }}</h1>
        <div class="w-full sm:w-auto">
            <div class="flex w-full flex-nowrap items-center justify-start gap-2 overflow-x-auto pb-1 sm:w-auto sm:justify-end">
                @if ($selectedUserIds !== [])
                    <flux:button
                        type="button"
                        size="sm"
                        variant="danger"
                        icon="trash"
                        wire:click="confirmDeleteSelectedUsers"
                    >
                        <span>Delete Selected ({{ count($selectedUserIds) }})</span>
                    </flux:button>
                @endif
                <flux:button
                    type="button"
                    size="sm"
                    variant="primary"
                    icon="user-plus"
                    x-on:click="showUserModal = true"
                    wire:click="openCreateModal"
                >
                    Add {{ rtrim($moduleTitle, 's') }}
                </flux:button>
                <flux:button
                    type="button"
                    size="sm"
                    variant="primary"
                    icon="arrow-up-tray"
                    x-on:click="showImportModal = true"
                    wire:click="importUsers"
                >
                    Import {{ $moduleTitle }}
                </flux:button>
                <flux:button
                    type="button"
                    size="sm"
                    variant="outline"
                    icon="arrow-path"
                    wire:click="showLatestImportStatus"
                >
                    Latest Import Status
                </flux:button>
                <flux:button
                    type="button"
                    size="sm"
                    variant="outline"
                    icon="book-open"
                    wire:click="downloadGuide"
                >
                    Download Guide
                </flux:button>
            </div>
        </div>
    </div>

    @if ($toolbarMessage !== '')
        <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-400/45 bg-amber-500/10 px-4 py-2 text-sm text-amber-200">
            <span>{{ $toolbarMessage }}</span>
            <flux:button type="button" size="xs" variant="ghost" wire:click="dismissToolbarMessage">Dismiss</flux:button>
        </div>
    @endif

    @if ($importErrors !== [])
        <div class="rounded-xl border border-rose-400/45 bg-rose-500/10 px-4 py-3 text-sm text-rose-100">
            <div class="flex items-center justify-between gap-3">
                <p class="font-semibold">Import errors</p>
                <span class="text-xs uppercase tracking-wide text-rose-200/80">{{ count($importErrors) }} issue{{ count($importErrors) === 1 ? '' : 's' }}</span>
            </div>
            <ul class="mt-3 space-y-1 text-xs text-rose-100/90">
                @foreach (collect($importErrors)->take(12) as $errorMessage)
                    <li>{{ $errorMessage }}</li>
                @endforeach
            </ul>
            @if (count($importErrors) > 12)
                <p class="mt-3 text-xs text-rose-200/80">Showing first 12 errors only. Fix these rows first, then re-upload.</p>
            @endif
        </div>
    @endif

    <section class="admin-card admin-card-pad mt-4 border-white/10">
        <div class="admin-filters-label">Filters</div>
        <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
            <div class="grid flex-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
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
            @if ($canViewAcademicTermFilter)
                <x-filter-dropdown
                    model="termScope"
                    :value="$termScope"
                    :options="$academicTermOptions"
                />
            @endif
            </div>
            <flux:button type="button" size="sm" variant="outline" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column>
                            <input type="checkbox" wire:model.live="selectPage" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                        </flux:table.column>
                        <flux:table.column>Name</flux:table.column>
                        <flux:table.column>Email</flux:table.column>
                        <flux:table.column>{{ $roleName === 'student' ? 'Student Number' : 'Employee ID' }}</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column data-col="academic-term-added">Academic Term Added</flux:table.column>
                        <flux:table.column>Academic Term History</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($records as $record)
                        <flux:table.row wire:key="{{ $roleName }}-row-{{ $record->id }}">
                            <flux:table.cell>
                                <input type="checkbox" value="{{ $record->id }}" wire:model.live="selectedUserIds" class="rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $record->name }}</flux:table.cell>
                            <flux:table.cell>{{ $record->email ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $record->user_code }}</flux:table.cell>
                            <flux:table.cell>{{ $record->department?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell data-col="academic-term-added">
                                <span class="grc-tag grc-academic-term-badge">
                                    {{ $record->addedAcademicTerm?->label ?? '-' }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $record->academicTerms->sortByDesc('academic_year_start')->map(fn ($term) => $term->label)->join(', ') ?: '-' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <span class="grc-tag grc-status-badge {{ $record->status === 'active' ? 'grc-status-active' : 'grc-status-inactive' }}">
                                    {{ ucfirst($record->status) }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item :href="route('users.qr.show', $record)" target="_blank" icon="qr-code">QR Code</flux:menu.item>
                                        <flux:menu.item
                                            x-on:click="showUserModal = true"
                                            wire:click="openEditModal({{ $record->id }})"
                                            icon="pencil-square"
                                        >Edit</flux:menu.item>
                                        <flux:menu.item
                                            x-on:click="showResetUserPasswordModal = true"
                                            wire:click="confirmResetUserPassword({{ $record->id }})"
                                            icon="key"
                                        >Reset Password</flux:menu.item>
                                        <flux:menu.item
                                            x-on:click="showDeleteUserModal = true"
                                            wire:click="confirmDeleteUser({{ $record->id }})"
                                            icon="trash"
                                            variant="danger"
                                        >Delete</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="9" class="py-0">
                                <x-attendance-empty-state icon="users" title="No records found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination
            :paginator="$records"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
    </div>

    <div x-show="showUserModal" x-cloak class="grc-modal-backdrop z-50">
        <div class="grc-modal-frame mx-auto max-w-3xl">
            <div class="grc-modal-shell">
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100" >{{ $isEditing ? 'Edit '.rtrim($moduleTitle, 's') : 'Create '.rtrim($moduleTitle, 's') }}</h3>
                </div>

                <form wire:submit.prevent="saveUser" class="space-y-4 px-5 py-4 sm:px-6">
                    <div class="space-y-4">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">First Name</label>
                            <input type="text" required maxlength="255" wire:model.defer="firstName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('firstName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Middle Name</label>
                            <input type="text" maxlength="255" wire:model.defer="middleName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('middleName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Last Name</label>
                            <input type="text" required maxlength="255" wire:model.defer="lastName" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('lastName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Email</label>
                            <input type="email" maxlength="255" wire:model.defer="email" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('email') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">{{ $roleName === 'student' ? 'Student Number' : 'Employee ID' }}</label>
                            <input type="text" required maxlength="255" wire:model.defer="userCode" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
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
                        <div class="relative">
                            <x-form-dropdown
                                label="Added In Academic Term"
                                model="addedAcademicTermId"
                                :value="$addedAcademicTermId"
:options="['' => 'No Academic Term'] + collect($academicTermOptions)
                                        ->filter(fn ($scopeLabel, $scopeValue) => str_starts_with((string) $scopeValue, 'term:'))
                                        ->mapWithKeys(fn ($scopeLabel, $scopeValue) => [str_replace('term:', '', (string) $scopeValue) => $scopeLabel])
                                        ->all()"
                            />
                            @error('addedAcademicTermId') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="relative">
                            <x-form-dropdown
                                label="Status"
                                model="status"
                                :value="$status"
                                required
                                :options="[
                                    'active' => 'Active',
                                    'inactive' => 'Inactive',
                                ]"
                            />
                            @error('status') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="min-w-0">
                            <label class="block min-h-10 text-sm font-semibold text-zinc-700 dark:text-zinc-200">Password {{ $isEditing ? '(Optional)' : '(Optional - auto-generated if blank)' }}</label>
                            <flux:input type="password" wire:model.defer="password" autocomplete="new-password" viewable class="mt-1" />
                            @error('password') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div class="min-w-0">
                            <label class="block min-h-10 text-sm font-semibold text-zinc-700 dark:text-zinc-200">Confirm Password</label>
                            <flux:input type="password" wire:model.defer="password_confirmation" autocomplete="new-password" viewable class="mt-1" />
                            @error('password_confirmation') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    </div>

                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="ghost" x-on:click="showUserModal = false" wire:click="closeUserModal">Cancel</flux:button>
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
                            <span>{{ $isEditing ? 'Update' : 'Create' }} {{ rtrim($moduleTitle, 's') }}</span>
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<div
        x-data="{
            importFileName: '',
            importFileValid: false,
            importFileInvalid: false,
            acceptedExtensions: ['xlsx', 'xls', 'csv', 'txt'],
            checkImportFile(event) {
                const file = event.target.files[0];
                if (! file) {
                    this.importFileName = '';
                    this.importFileValid = false;
                    this.importFileInvalid = false;
                    return;
                }
                const ext = file.name.split('.').pop() ?? '';
                this.importFileName = file.name;
                this.importFileValid = this.acceptedExtensions.includes(ext);
                this.importFileInvalid = ! this.acceptedExtensions.includes(ext);
            },
            resetImportFileFeedback() {
                this.importFileName = '';
                this.importFileValid = false;
                this.importFileInvalid = false;
            },
            init() {
                this.$watch('showImportModal', (value) => {
                    if (! value) {
                        this.resetImportFileFeedback();
                    }
                });
            },
        }"
        x-show="showImportModal"
        x-cloak
        class="grc-modal-backdrop z-[65]"
    >
            <div class="grc-modal-shell max-w-2xl">
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Import {{ $moduleTitle }}</h3>
                </div>

                <form wire:submit.prevent="processImport" class="space-y-4 px-5 py-4">
                    <p class="text-sm text-zinc-600 dark:text-zinc-300">
                        @if ($roleName === 'student')
                            Upload <strong>Excel (.xlsx, .xls)</strong> or <strong>CSV</strong> with required columns:
                            <strong>STUDENT NUMBER</strong>, <strong>Name (Last, First Middle)</strong>.
                            Optional: Year Level, Course/Program, Scholarship Type.
                        @elseif ($roleName === 'employee')
                            Upload <strong>Excel (.xlsx, .xls)</strong> or <strong>CSV</strong> with required columns:
                            <strong>employee_id</strong> (format: <code>GRCMMYY-XXX</code>), <strong>first_name</strong>, <strong>last_name</strong>.
                            Optional: middle_name, email, department, status, password.
                        @else
                            Upload <strong>Excel (.xlsx, .xls)</strong> or <strong>CSV</strong> with required columns:
                            <strong>first_name</strong>, <strong>last_name</strong>, <strong>user_code</strong>.
                            Optional: middle_name, email, department, status, password.
                        @endif
                    </p>

                    {{-- Prominent Download Template section --}}
                    <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 dark:border-sky-900/50 dark:bg-sky-950/30">
                        <div class="flex items-center gap-2">
                            <svg class="h-5 w-5 shrink-0 text-sky-600 dark:text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                            <p class="text-sm font-medium text-sky-800 dark:text-sky-200">Need a template?</p>
                        </div>
                        <p class="mt-1 text-xs text-sky-600 dark:text-sky-300">Download the template file to ensure your import data matches the required format exactly.</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-sky-400"
                                wire:click="downloadTemplate"
                            >
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v12m0 0 3.75-3.75M12 15l-3.75-3.75" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5" />
                                </svg>
                                Download Excel Template
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200 dark:hover:border-zinc-600"
                                wire:click="downloadCsvTemplate"
                            >
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.5 6.75A2.25 2.25 0 0 1 6.75 4.5h6.879c.597 0 1.169.237 1.591.659l3.621 3.621c.422.422.659.994.659 1.591v6.879a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 17.25V6.75Z" />
                                </svg>
                                CSV
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Import File</label>
                        <div class="relative mt-1">
                            <input
                                type="file"
                                wire:model="importFile"
                                accept=".xlsx,.xls,.csv,.txt,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                                x-on:change="checkImportFile($event)"
                                class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 file:mr-3 file:rounded file:border-0 file:bg-sky-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-sky-700 hover:file:bg-sky-200 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:file:bg-sky-900/40 dark:file:text-sky-200 dark:hover:file:bg-sky-900/60"
                                :class="{
                                    'border-rose-500 dark:border-rose-500': importFileInvalid,
                                    'border-emerald-500 dark:border-emerald-500': importFileValid,
                                }"
                            >
                            {{-- Valid file indicator --}}
                            <div
                                x-show="importFileValid"
                                x-cloak
                                class="mt-1.5 flex items-center gap-1.5 text-xs text-emerald-600 dark:text-emerald-400"
                            >
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 4.5 4.5 10.5-10.5" />
                                </svg>
                                <span x-text="importFileName"></span>
                                <span class="text-emerald-500 dark:text-emerald-500">&#x2022;</span>
                                <span>File accepted</span>
                            </div>
                            {{-- Invalid file indicator --}}
                            <div
                                x-show="importFileInvalid"
                                x-cloak
                                class="mt-1.5 flex items-center gap-1.5 text-xs text-rose-600 dark:text-rose-400"
                            >
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m0 3.75h.008v.008H12v-.008Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6" />
                                </svg>
                                <span x-text="importFileName"></span>
                                <span class="text-rose-300 dark:text-rose-500">&#x2022;</span>
                                <span>Invalid file type. Accepted: .xlsx, .xls, .csv</span>
                            </div>
                        </div>
                        @error('importFile') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Accepted: .xlsx, .xls, .csv</p>
                    </div>

                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="ghost" x-on:click="showImportModal = false" wire:click="closeImportModal">Cancel</flux:button>
                        <flux:button
                            type="submit"
                            variant="primary"
                            wire:loading.attr="disabled"
                            wire:target="importFile"
                        >
                            {{-- Default state --}}
                            <span wire:loading.remove.inline-flex wire:target="importFile" class="inline-flex items-center gap-2">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v12m0 0 4-4m-4 4-4-4" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5" />
                                </svg>
                                Run Import
                            </span>
                            {{-- Uploading state --}}
                            <span wire:loading.inline-flex wire:target="importFile" class="inline-flex items-center gap-2">
                                <svg class="h-4 w-4 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182" />
                                </svg>
                                Uploading file&hellip;
                            </span>
                        </flux:button>
                    </div>
</form>
            </div>
    </div>

    {{-- Import Progress Modal --}}
    <div
        x-data="{
            showErrors: false,
        }"
        x-show="showImportProgressModal"
        x-cloak
        class="grc-modal-backdrop z-[65]"
    >
            <div
                wire:poll.2s="pollImportProgress"
                class="grc-modal-shell max-w-2xl"
            >
                <div class="grc-modal-header">
                    <div class="flex items-center gap-3">
                        @if ($activeImportStatus === 'processing')
                            <svg class="h-5 w-5 animate-spin text-sky-500" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                        @elseif ($activeImportStatus === 'completed')
                            <svg class="h-5 w-5 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        @else
                            <svg class="h-5 w-5 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        @endif
                        <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                            @if ($activeImportStatus === 'processing')
                                Importing {{ $moduleTitle }}...
                            @elseif ($activeImportStatus === 'completed')
                                Import Complete
                            @else
                                Import Failed
                            @endif
                        </h3>
                    </div>
                </div>

                <div class="grc-modal-body space-y-4">
                    {{-- Progress bar --}}
                    <div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-zinc-600 dark:text-zinc-300">
                                Chunk {{ $activeImportProcessedChunks }} of {{ $activeImportTotalChunks }}
                            </span>
                            <span class="font-medium text-zinc-600 dark:text-zinc-300">
                                {{ $activeImportTotalRows }} rows
                            </span>
                        </div>
                        @php
                            $pct = $activeImportTotalChunks > 0 ? min(100, (int) (($activeImportProcessedChunks / $activeImportTotalChunks) * 100)) : 0;
                            $barColor = $activeImportStatus === 'completed'
                                ? 'bg-emerald-500'
                                : ($activeImportStatus === 'failed' ? 'bg-rose-500' : 'bg-sky-500');
                        @endphp
                        <div class="mt-2 h-3 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                            <div class="h-3 rounded-full {{ $barColor }} transition-all duration-300" style="width: {{ $pct }}%"></div>
                        </div>
                        <div class="mt-1 flex justify-between text-xs text-zinc-500">
                            <span>{{ $pct }}% complete</span>
                            @if ($activeImportStatus === 'processing')
                                <span class="flex items-center gap-1">
                                    <span class="relative flex h-2 w-2">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-sky-400 opacity-75"></span>
                                        <span class="relative inline-flex h-2 w-2 rounded-full bg-sky-500"></span>
                                    </span>
                                    Processing...
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Counters --}}
                    <div class="grid grid-cols-3 gap-4">
                        <div class="rounded-xl border border-emerald-500/20 bg-emerald-500/5 px-3 py-2 text-center">
                            <div class="text-2xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $activeImportCreatedCount }}</div>
                            <div class="text-xs font-medium uppercase tracking-wide text-emerald-600 dark:text-emerald-400">Created</div>
                        </div>
                        <div class="rounded-xl border border-sky-500/20 bg-sky-500/5 px-3 py-2 text-center">
                            <div class="text-2xl font-bold tabular-nums text-sky-600 dark:text-sky-400">{{ $activeImportUpdatedCount }}</div>
                            <div class="text-xs font-medium uppercase tracking-wide text-sky-600 dark:text-sky-400">Updated</div>
                        </div>
                        <div class="rounded-xl border border-rose-500/20 bg-rose-500/5 px-3 py-2 text-center">
                            <div class="text-2xl font-bold tabular-nums text-rose-600 dark:text-rose-400">{{ $activeImportFailedCount }}</div>
                            <div class="text-xs font-medium uppercase tracking-wide text-rose-600 dark:text-rose-400">Failed</div>
                        </div>
                    </div>

                    {{-- Chunk status list (collapsible) --}}
                    @if (count($chunkStatuses) > 0)
                        <details class="group">
                            <summary class="flex cursor-pointer items-center gap-2 text-sm font-medium text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300">
                                <svg class="h-4 w-4 transition-transform group-open:rotate-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                                Chunk details
                            </summary>
                            <ul class="mt-2 max-h-48 overflow-y-auto space-y-1 rounded-lg border border-zinc-200 bg-zinc-50 p-2 dark:border-zinc-700 dark:bg-zinc-800/50">
                                @foreach ($chunkStatuses as $chunk)
                                    <li class="flex items-center gap-2 text-xs">
                                        <span class="w-6 font-mono text-zinc-400">#{{ $chunk['chunk_index'] }}</span>
                                        @if ($chunk['status'] === 'completed')
                                            <svg class="h-3.5 w-3.5 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                            <span class="text-emerald-600 dark:text-emerald-400">Done</span>
                                            <span class="text-zinc-400">+{{ $chunk['created_count'] }}/~{{ $chunk['updated_count'] }}</span>
                                        @elseif ($chunk['status'] === 'failed')
                                            <svg class="h-3.5 w-3.5 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                            <span class="text-rose-600 dark:text-rose-400">Failed</span>
                                            <span class="text-zinc-400">{{ $chunk['failed_count'] }} errors</span>
                                        @elseif ($chunk['status'] === 'processing')
                                            <svg class="h-3.5 w-3.5 animate-spin text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83" stroke-linecap="round" stroke-width="2" /></svg>
                                            <span class="text-amber-600 dark:text-amber-400">Processing</span>
                                        @else
                                            <span class="text-zinc-400">&#x25CB;</span>
                                            <span class="text-zinc-500">Pending</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif

                    {{-- Error panel --}}
                    @if (count($activeImportErrors) > 0)
                        <div class="rounded-xl border border-amber-400/30 bg-amber-500/10 px-4 py-3">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold text-amber-700 dark:text-amber-400">
                                    {{ count($activeImportErrors) }} row(s) failed
                                </p>
                                <button type="button" class="text-xs text-amber-600 hover:text-amber-800 dark:text-amber-400 dark:hover:text-amber-300" x-on:click="showErrors = !showErrors">
                                    <span x-text="showErrors ? 'Hide' : 'Show'"></span> errors
                                </button>
                            </div>
                            <ul x-show="showErrors" class="mt-2 space-y-1 max-h-40 overflow-y-auto">
                                @foreach (collect($activeImportErrors)->take(20) as $error)
                                    <li class="font-mono text-xs text-amber-700 dark:text-amber-300">{{ $error }}</li>
                                @endforeach
                                @if (count($activeImportErrors) > 20)
                                    <li class="text-xs italic text-amber-600 dark:text-amber-500">...and {{ count($activeImportErrors) - 20 }} more errors</li>
                                @endif
                            </ul>
                        </div>
                    @endif
                </div>

                {{-- Footer --}}
                <div class="grc-modal-footer">
                    <flux:button type="button" variant="primary" x-on:click="showImportProgressModal = false" wire:click="closeImportProgressModal">
                        {{ $activeImportStatus === 'processing' ? 'Close & Continue in Background' : 'Dismiss' }}
                    </flux:button>
                </div>
            </div>
    </div>

    <div x-show="showDeleteUserModal" x-cloak class="grc-modal-backdrop z-[60]">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete {{ rtrim($moduleTitle, 's') }}</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this {{ strtolower(rtrim($moduleTitle, 's')) }}?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showDeleteUserModal = false" wire:click="cancelDeleteUser">Cancel</flux:button>
                    <flux:button type="button" variant="danger" wire:click="proceedDeleteUser">
                        <span>Delete</span>
                    </flux:button>
                </div>
            </div>
    </div>

    <div x-show="showResetUserPasswordModal" x-cloak class="grc-modal-backdrop z-[60]">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reset {{ rtrim($moduleTitle, 's') }} Password</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">The default password uses the user&apos;s last name and ID/code (for example, <code class="font-mono">delacruzGRC100</code>) and will be shown once after the reset. Continue?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showResetUserPasswordModal = false" wire:click="cancelResetUserPassword">Cancel</flux:button>
                    <flux:button type="button" variant="primary" wire:click="proceedResetUserPassword">
                        <span>Reset Password</span>
                    </flux:button>
                </div>
            </div>
    </div>

    <div x-show="showDeleteSelectedUsersModal" x-cloak class="grc-modal-backdrop z-[60]">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Selected {{ $moduleTitle }}</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Delete {{ count($selectedUserIds) }} selected {{ strtolower($moduleTitle) }}?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showDeleteSelectedUsersModal = false" wire:click="cancelDeleteSelectedUsers">Cancel</flux:button>
                    <flux:button type="button" variant="danger" wire:click="proceedDeleteSelectedUsers">
                        <span>Delete Selected</span>
                    </flux:button>
                </div>
            </div>
    </div>
</div>



