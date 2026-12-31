<div
    x-data="{
        showAdminModal: $wire.entangle('showAdminModal'),
        selectedRole: $wire.entangle('selectedRole').live,
        showDeleteAdministratorModal: $wire.entangle('showDeleteAdministratorModal'),
        showResetAdministratorPasswordModal: $wire.entangle('showResetAdministratorPasswordModal'),
        showResetAdministratorEmailModal: $wire.entangle('showResetAdministratorEmailModal'),
        showDeleteSelectedAdministratorsModal: $wire.entangle('showDeleteSelectedAdministratorsModal'),
    }"
    class="{{ $actionsOnly ? 'contents [&>ui-modal]:contents' : 'flex w-full flex-1 flex-col gap-4 rounded-xl' }}"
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

    @unless ($embedded)
    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Super Admin</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Administrators</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="shield-check" class="size-5" />
            </div>
            <flux:heading size="xl">Administrators</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Manage admin, superadmin, and department head records.</flux:text>
    </div>
    @endunless

    <div class="{{ $actionsOnly ? 'contents' : 'admin-page min-w-0' }}">
        <div class="{{ $actionsOnly ? 'contents' : 'admin-header' }}">
            <div class="{{ $actionsOnly ? 'contents' : 'flex flex-wrap items-center justify-end gap-2 w-full' }}">
                @if (! $actionsOnly && ! $embedded && auth()->user()?->hasRole('superadmin'))
                    <flux:button type="button" wire:click="openUserManagementModule('employees')" size="sm" variant="filled" icon="briefcase">Manage Employees</flux:button>
                    <flux:button type="button" wire:click="openUserManagementModule('user-access')" size="sm" variant="filled" icon="key">Manage User Access</flux:button>
                @elseif (! $actionsOnly && ! $embedded)
                    <flux:button href="{{ route('employees') }}" wire:navigate size="sm" variant="filled" icon="briefcase">Manage Employees</flux:button>
                    <flux:button href="{{ route('user-access') }}" wire:navigate size="sm" variant="filled" icon="key">Manage User Access</flux:button>
                @endif

                @unless ($actionsOnly)
                    <x-filter-clear-button variant="filled" :loading="false" wire:click="clearFilters" />
                @endunless

                <flux:button
                    type="button"
                    size="sm"
                    variant="primary"
                    icon="plus"
                    x-on:click="showAdminModal = true"
                    wire:click="openCreateModal"
                    class="w-full shrink-0 justify-center sm:w-auto"
                >
                    New Administrator
                </flux:button>
            </div>
        </div>

        @unless ($actionsOnly)
        <flux:separator class="mb-6" />

        @error('administrator')
            <div class="rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">{{ $message }}</div>
        @enderror

        <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Administrator filters">
            <span class="sr-only">Administrator Accounts</span>
            <div class="admin-filters-label">Filters</div>
            <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="sr-only" for="admin-search">Search administrators by name, email, or ID</label>
                <input
                    id="admin-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search name, code, or email"
                    aria-label="Search administrators by name, email, or ID"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
                >
                <select
                    wire:model.live="statusFilter"
                    aria-label="Filter administrators by status"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                    <option value="all">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <select
                    wire:model.live="roleFilter"
                    aria-label="Filter administrators by role"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                    <option value="all">All Roles</option>
                    @foreach ($roleOptions as $roleName)
                        <option value="{{ $roleName }}">{{ $roleName }}</option>
                    @endforeach
                </select>
            </div>
        </section>

        <div class="admin-card admin-table-panel mt-4">
            <div class="reference-table-toolbar" data-table-selection-toolbar>
                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                        <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select administrators on this page">
                        Select page
                    </label>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedAdministratorIds) }} selected</span>
                    @if ($selectedAdministratorIds !== [])
                        <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="updatedSelectPage(false)">Clear Selection</flux:button>
                    @endif
                </div>
                <x-bulk-action-menu
                    :selected-count="count($selectedAdministratorIds)"
                    selected-label="administrators"
                    single-selection-message="Select at least one more administrator to open bulk actions."
                >
                    @if ($this->selectedHasInactive())
                        <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="bulkSetAdministratorStatus('active')" wire:loading.attr="disabled" wire:target="bulkSetAdministratorStatus">Activate</flux:menu.item>
                    @endif
                    @if ($this->selectedHasActive())
                        <flux:menu.item as="button" type="button" icon="pause-circle" class="w-full cursor-pointer" wire:click="confirmBulkDeactivateAdministrators">Deactivate</flux:menu.item>
                    @endif
                    <flux:menu.item as="button" type="button" icon="building-office-2" class="w-full cursor-pointer" wire:click="openBulkDepartmentModal">Assign department</flux:menu.item>
                    <flux:menu.item as="button" type="button" icon="arrow-down-tray" class="w-full cursor-pointer" wire:click="exportSelectedAdministrators" wire:loading.attr="disabled" wire:target="exportSelectedAdministrators">Export selected</flux:menu.item>
                    <flux:menu.separator />
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="trash"
                        class="w-full cursor-pointer text-rose-600"
                        x-on:click="showDeleteSelectedAdministratorsModal = true"
                        wire:click="confirmDeleteSelectedAdministrators"
                    >
                        Delete selected
                    </flux:menu.item>
                </x-bulk-action-menu>
            </div>
            @error('bulk')
                <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
            @enderror
            <div class="w-full overflow-x-auto scrollbar-hide" data-responsive-table="scroll" role="region" aria-label="Administrators table" tabindex="0">
                <flux:table id="administrators-table" class="w-full min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column wire:click="sortBy('name')" class="cursor-pointer">Name</flux:table.column>
                    <flux:table.column wire:click="sortBy('email')" class="cursor-pointer">Email</flux:table.column>
                    <flux:table.column>Employee ID</flux:table.column>
                    <flux:table.column>Role &amp; Scholarship Position</flux:table.column>
                    <flux:table.column>Department</flux:table.column>
                    <flux:table.column wire:click="sortBy('is_active')" class="cursor-pointer">Status</flux:table.column>
                    <flux:table.column class="text-right">Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($administrators as $administrator)
                        @php($administratorRole = $administrator->roles->first())
                        <flux:table.row :key="$administrator->id" data-key="{{ $administrator->id }}">
                            <flux:table.cell data-col="name" data-column-label="Name" class="min-w-0 overflow-hidden">
                                <div class="admin-user-cell">
                                    <input type="checkbox" value="{{ $administrator->id }}" wire:model.live="selectedAdministratorIds" class="size-3.5 shrink-0 rounded border-zinc-300 text-red-600 focus:ring-red-500 dark:border-zinc-700" aria-label="Select {{ $administrator->name }}">
                                    <flux:avatar size="xs" :name="$administrator->name" />
                                    <div class="min-w-0">
                                        <div class="admin-user-name truncate">{{ $administrator->name }}</div>
                                    </div>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="email" data-column-label="Email" class="min-w-0 overflow-hidden">
                                <span class="admin-user-meta block truncate">{{ $administrator->email ?: 'No email on file' }}</span>
                            </flux:table.cell>
                            <flux:table.cell data-col="employee_id" data-column-label="Employee ID" class="min-w-0 overflow-hidden">
                                <span class="admin-user-meta block truncate">{{ $administrator->user_code ?: '—' }}</span>
                            </flux:table.cell>
                            <flux:table.cell data-col="role" data-column-label="Role" class="whitespace-nowrap">
                                @if ($administratorRole)
                                    <flux:badge
                                        class="grc-tag"
                                        size="sm"
                                        :color="match($administratorRole->name) {
                                            'superadmin' => 'blue',
                                            'admin' => 'blue',
                                            'department_head' => 'amber',
                                            default => 'gray',
                                        }"
                                    >{{ str($administratorRole->name)->headline() }}</flux:badge>
                                    @if ($administratorRole->name === 'admin' && $administrator->scholarshipPosition())
                                        <span class="admin-user-meta ms-1">{{ $administrator->scholarshipPosition() === 'scholar_head' ? 'Head' : 'Assistant' }}</span>
                                    @elseif ($administratorRole->name === 'admin')
                                        <span class="admin-user-meta ms-1">Position not assigned</span>
                                    @endif
                                @else
                                    <span class="admin-user-meta">No Role</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell data-col="department" data-column-label="Department" class="min-w-0 overflow-hidden">
                                <span class="admin-user-meta block truncate">{{ $administrator->department?->name ?? 'No department assigned' }}</span>
                            </flux:table.cell>
                            <flux:table.cell data-col="status" data-column-label="Status" class="whitespace-nowrap">
                                <flux:badge class="grc-tag" size="sm" :color="$administrator->status === 'active' ? 'green' : 'red'">
                                    {{ $administrator->status === 'active' ? 'Active' : 'Inactive' }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" data-column-label="Actions" class="whitespace-nowrap text-right">
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item :href="route('users.qr.show', $administrator)" target="_blank" icon="qr-code">QR Code</flux:menu.item>
                                        <flux:menu.item
                                            wire:click="openEditModal({{ $administrator->id }})"
                                            x-on:click="showAdminModal = true"
                                            icon="pencil-square"
                                        >Edit</flux:menu.item>
                                        <flux:menu.item
                                            wire:click="confirmResetAdministratorPassword({{ $administrator->id }})"
                                            x-on:click="showResetAdministratorPasswordModal = true"
                                            icon="key"
                                        >Reset Password</flux:menu.item>
                                        @unless ($administrator->isProtectedSuperAdmin())
                                            <flux:menu.item
                                                wire:click="confirmResetAdministratorEmail({{ $administrator->id }})"
                                                icon="envelope"
                                            >Reset Email</flux:menu.item>
                                        @endunless
                                        <flux:menu.item
                                            wire:click="confirmDeleteAdministrator({{ $administrator->id }})"
                                            x-on:click="showDeleteAdministratorModal = true"
                                            icon="trash"
                                            variant="danger"
                                        >Delete</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state icon="user-group" title="No administrators found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
                </flux:table>
            </div>

            <x-attendance-pagination
                :paginator="$administrators"
                class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
            />
        </div>
        @endunless
    </div>

    <div x-show="showAdminModal" x-cloak class="grc-modal-backdrop z-50">
        <div class="grc-modal-frame mx-auto max-w-3xl">
            <div class="grc-modal-shell">
                <div class="grc-modal-header">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100" >{{ $isEditing ? 'Edit Administrator' : 'Create Administrator' }}</h3>
                </div>

                <form wire:submit.prevent="saveAdministrator" class="space-y-4 px-5 py-4 sm:px-6">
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
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Employee ID</label>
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
                        @php($adminRoleId = (string) array_search('admin', $roleOptions, true))
                        <div>
                            <label for="administrator-primary-role" class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Primary system role <span class="text-rose-500" aria-hidden="true">*</span></label>
                            <select id="administrator-primary-role" wire:model.live="selectedRole" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                                <option value="">Select one role</option>
                                @foreach ($roleOptions as $roleId => $roleName)
                                    <option value="{{ $roleId }}">{{ str($roleName)->headline() }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Each account must have exactly one primary system role.</p>
                            @error('selectedRole') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div x-show="String(selectedRole) === '{{ $adminRoleId }}'" x-cloak>
                            <label for="administrator-scholarship-position" class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Scholarship position <span class="text-xs font-normal text-zinc-500">(Admin only)</span></label>
                            <select id="administrator-scholarship-position" wire:model.defer="scholarshipPosition" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                                <option value="">Select Admin position</option>
                                <option value="scholar_head">Scholarship Head</option>
                                <option value="assistant">Scholarship Assistant</option>
                            </select>
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Choose Head or Assistant. Head may finalize Renewals and issue vouchers.</p>
                            @error('scholarshipPosition') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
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
                        <flux:button type="button" variant="ghost" x-on:click="showAdminModal = false" wire:click="closeAdminModal">Cancel</flux:button>
                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveAdministrator">
                            <span>{{ $isEditing ? 'Update Administrator' : 'Create Administrator' }}</span>
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div x-show="showDeleteAdministratorModal" x-cloak class="grc-modal-backdrop z-[60]">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Administrator</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this administrator?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showDeleteAdministratorModal = false" wire:click="cancelDeleteAdministrator">Cancel</flux:button>
                    <flux:button type="button" variant="danger" wire:click="proceedDeleteAdministrator" wire:loading.attr="disabled" wire:target="proceedDeleteAdministrator">
                        <span>Delete</span>
                    </flux:button>
                </div>
            </div>
    </div>

    <div x-show="showResetAdministratorPasswordModal" x-cloak class="grc-modal-backdrop z-[60]">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reset Administrator Password</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">The default password uses the administrator&apos;s last name and employee ID (for example, <code class="font-mono">DelacruzGRC100</code>) and will be shown once after the reset. Continue?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showResetAdministratorPasswordModal = false" wire:click="cancelResetAdministratorPassword">Cancel</flux:button>
                    <flux:button type="button" variant="primary" wire:click="proceedResetAdministratorPassword" wire:loading.attr="disabled" wire:target="proceedResetAdministratorPassword">
                        <span>Reset Password</span>
                    </flux:button>
                </div>
            </div>
    </div>

    <div x-show="showResetAdministratorEmailModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="reset-administrator-email-title">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
                <h3 id="reset-administrator-email-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reset Administrator Email</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">This clears the user&apos;s email and verification state. They will be asked to set and verify a new email address on their next login. Continue?</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showResetAdministratorEmailModal = false" wire:click="cancelResetAdministratorEmail">Cancel</flux:button>
                    <flux:button type="button" variant="primary" wire:click="proceedResetAdministratorEmail" wire:loading.attr="disabled" wire:target="proceedResetAdministratorEmail">
                        <span>Reset Email</span>
                    </flux:button>
                </div>
            </div>
    </div>

    <div x-show="showDeleteSelectedAdministratorsModal" x-cloak class="grc-modal-backdrop z-[60]">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
                <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Selected Administrators</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Delete {{ count($selectedAdministratorIds) }} selected administrators? Current user and `superadmin` accounts are preserved automatically.</p>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showDeleteSelectedAdministratorsModal = false" wire:click="cancelDeleteSelectedAdministrators">Cancel</flux:button>
                    <flux:button type="button" variant="danger" wire:click="proceedDeleteSelectedAdministrators" wire:loading.attr="disabled" wire:target="proceedDeleteSelectedAdministrators">
                        <span>Delete Selected</span>
                    </flux:button>
                </div>
            </div>
    </div>

    <x-confirm-modal
        :show="$showBulkDeactivateAdministratorsModal"
        title="Deactivate Selected Administrators"
        confirm-label="Deactivate"
        confirm-action="proceedBulkDeactivateAdministrators"
        cancel-action="cancelBulkDeactivateAdministrators"
        variant="danger"
    >
        Deactivate <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedAdministratorIds) }}</strong> selected administrator(s)? Protected superadmin and your own account are skipped automatically.
    </x-confirm-modal>

    @if ($showBulkDepartmentModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="admin-bulk-dept-title" x-on:keydown.escape.window="$wire.cancelBulkDepartment()" x-on:click.self="$wire.cancelBulkDepartment()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="admin-bulk-dept-title">Assign Department ({{ count($selectedAdministratorIds) }})</h3>
                <form wire:submit="confirmBulkDepartment" class="mt-4 space-y-4">
                    <div>
                        <flux:select wire:model="bulkDepartmentId" label="Department" required>
                            <option value="">Select department</option>
                            @foreach ($departmentOptions as $deptId => $deptName)
                                <option value="{{ $deptId }}">{{ $deptName }}</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelBulkDepartment">Cancel</flux:button>
                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="confirmBulkDepartment">Assign Department</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-temp-password-modal :password="$generatedPassword" />

    <flux:modal :closable="false" wire:model.self="showUserManagementModal" class="grc-modal-shell w-[95vw] max-w-7xl">
        @if ($showUserManagementModal)
            <div class="max-h-[82vh] overflow-y-auto">
                <div class="mb-4 flex justify-end">
                    <flux:button type="button" size="sm" variant="ghost" wire:click="closeUserManagementModule">Close</flux:button>
                </div>
                @if ($activeUserManagementModule === 'employees')
                    <livewire:employees :key="'employees-inline'" />
                @elseif ($activeUserManagementModule === 'user-access')
                    <livewire:user-access :key="'user-access-inline'" />
                @endif
            </div>
        @endif
    </flux:modal>
</div>

