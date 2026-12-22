<div
    x-data="{
        showResetUserPasswordModal: $wire.entangle('showResetUserPasswordModal'),
    }"
    class="flex w-full flex-1 flex-col gap-4 rounded-xl"
>
    @unless ($embedded)
        <x-admin-module-header
            section="Super Admin"
            title="User Access"
            icon="key"
            description="Manage staff account status, resets, and account lifecycle actions."
        >
            <x-slot:actions>
                <flux:button type="button" size="sm" variant="filled" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
            </x-slot:actions>
        </x-admin-module-header>
    @endunless

    <div class="admin-page min-w-0">

    @error('user')
        <div class="rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">{{ $message }}</div>
    @enderror

        <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Access assignment filters">
            <span class="sr-only">Access Assignment Matrix</span>
            <div class="flex items-center justify-between gap-2">
                <div class="admin-filters-label">Filters</div>
                @if ($this->hasActiveFilters())
                    <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearFilters">Clear Filters</flux:button>
                @endif
            </div>
            <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="sr-only" for="user-access-search">Search users by name, code, or email</label>
                <input
                    id="user-access-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search name, code, or email"
                    aria-label="Search users by name, code, or email"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
                >
                <select
                    wire:model.live="statusFilter"
                    aria-label="Filter users by status"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                    <option value="all">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <select
                    wire:model.live="roleFilter"
                    aria-label="Filter users by role"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
                    <option value="all">All Roles</option>
                    @foreach ($roleFilterOptions as $val => $label)
                        <option value="{{ $val }}">{{ $val === 'superadmin' ? 'Super Admin' : str($label)->headline() }}</option>
                    @endforeach
                </select>
            </div>
        </section>

        <div class="admin-card admin-table-panel mt-4">
            <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                        <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select eligible users on this page">
                        Select page
                    </label>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedUserIds) }} selected</span>
                    @if ($selectedUserIds !== [])
                        <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearSelection">Clear Selection</flux:button>
                    @endif
                </div>
                <x-bulk-action-menu
                    :selected-count="count($selectedUserIds)"
                    selected-label="user accounts"
                    single-selection-message="Select at least one more user account to open bulk actions."
                >
                    @if ($this->selectedHasInactive())
                        <flux:menu.item as="button" type="button" icon="check-circle" class="w-full cursor-pointer" wire:click="bulkSetUserStatus('active')">Activate</flux:menu.item>
                    @endif
                    @if ($this->selectedHasActive())
                        <flux:menu.item as="button" type="button" icon="pause-circle" class="w-full cursor-pointer" wire:click="confirmBulkDeactivateUsers">Deactivate</flux:menu.item>
                    @endif
                    <flux:menu.item as="button" type="button" icon="building-office-2" class="w-full cursor-pointer" wire:click="openBulkDepartmentModal">Assign department</flux:menu.item>
                    <flux:menu.item as="button" type="button" icon="shield-check" class="w-full cursor-pointer" wire:click="openBulkRoleModal">Assign role</flux:menu.item>
                    <flux:menu.item as="button" type="button" icon="shield-exclamation" class="w-full cursor-pointer" wire:click="openBulkRemoveRoleModal">Remove role</flux:menu.item>
                    <flux:menu.item as="button" type="button" icon="user-group" class="w-full cursor-pointer" wire:click="openBulkTeamModal">Assign to team</flux:menu.item>
                    <flux:menu.item as="button" type="button" icon="user-minus" class="w-full cursor-pointer" wire:click="openBulkRemoveTeamModal">Remove from team</flux:menu.item>
                    <flux:menu.item as="button" type="button" icon="arrow-down-tray" class="w-full cursor-pointer" wire:click="exportSelectedUsers" wire:loading.attr="disabled" wire:target="exportSelectedUsers">Export selected</flux:menu.item>
                    <flux:menu.separator />
                    <flux:menu.item as="button" type="button" icon="trash" class="w-full cursor-pointer text-rose-600" wire:click="confirmDeleteSelectedUsers">Delete selected</flux:menu.item>
                </x-bulk-action-menu>
            </div>
            @error('bulk')
                <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
            @enderror
            <div class="w-full overflow-x-auto scrollbar-hide">
                <flux:table class="w-full min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column class="w-10"></flux:table.column>
                        <flux:table.column>Name</flux:table.column>
                        <flux:table.column>Employee ID</flux:table.column>
                        <flux:table.column>Email</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column>Roles</flux:table.column>
                        <flux:table.column class="text-right">Actions</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($users as $user)
                        <flux:table.row wire:key="access-row-{{ $user->id }}">
                            <flux:table.cell>
                                <input
                                    type="checkbox"
                                    value="{{ $user->id }}"
                                    wire:model.live="selectedUserIds"
                                    @disabled($user->id === auth()->id() || $user->isProtectedSuperAdmin())
                                    aria-label="Select {{ $user->name }}"
                                    class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                >
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $user->name }}</flux:table.cell>
                            <flux:table.cell>{{ $user->user_code ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $user->email ?? '-' }}</flux:table.cell>
                            <flux:table.cell>{{ $user->department?->name ?? '-' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge class="grc-tag" size="sm" :color="($user->status ?? 'active') === 'active' ? 'emerald' : 'rose'">
                                    {{ ucfirst($user->status ?? 'active') }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex max-w-[18rem] flex-nowrap items-center gap-1 overflow-hidden" title="{{ $user->roles->pluck('name')->implode(', ') ?: 'No role' }}">
                                    @forelse ($user->roles as $role)
                                        @php
                                            $roleColor = match ($role->name) {
                                                'superadmin' => 'amber',
                                                'admin' => 'sky',
                                                'department_head' => 'indigo',
                                                'pastor' => 'emerald',
                                                'cell_group_leader' => 'teal',
                                                'employee' => 'zinc',
                                                default => 'zinc',
                                            };
                                        @endphp
                                        <flux:badge class="grc-tag shrink-0" size="sm" :color="$roleColor">
                                            {{ str($role->name)->headline() }}
                                        </flux:badge>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">No role</span>
                                    @endforelse
                                    @if ($user->isProtectedSuperAdmin())
                                        <flux:badge class="grc-tag shrink-0" size="sm" color="rose">Protected</flux:badge>
                                    @endif
                                </div>
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                @if ($user->isProtectedSuperAdmin())
                                    <flux:button size="xs" variant="outline" icon="lock-closed" disabled>Protected</flux:button>
                                @else
                                    <flux:dropdown position="bottom">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                        <flux:menu.item
                                            wire:click="openAccountEditModal({{ $user->id }})"
                                            icon="user"
                                        >Edit Account</flux:menu.item>
                                        <flux:menu.item
                                            x-on:click="showResetUserPasswordModal = true"
                                            wire:click="confirmResetUserPassword({{ $user->id }})"
                                            icon="key"
                                        >Reset Password</flux:menu.item>
                                        <flux:menu.item
                                            wire:click="confirmResetUserEmail({{ $user->id }})"
                                            icon="envelope"
                                        >Reset Email</flux:menu.item>
                                        @if ($user->id !== auth()->id())
                                            @if ($user->status === 'active')
                                                <flux:menu.item
                                                    wire:click="confirmRoleChange({{ $user->id }}, 'deactivate')"
                                                    icon="pause-circle"
                                                >Deactivate Account</flux:menu.item>
                                            @else
                                                <flux:menu.item
                                                    wire:click="toggleSingleUserStatus({{ $user->id }})"
                                                    icon="check-circle"
                                                >Activate Account</flux:menu.item>
                                            @endif
                                        @endif
                                        @if (auth()->user()?->hasRole('superadmin') && ! $user->hasRole('superadmin') && $canPromoteSuperAdmin)
                                            <flux:menu.item
                                                wire:click="confirmRoleChange({{ $user->id }}, 'promote')"
                                                icon="shield-check"
                                            >Promote to Superadmin</flux:menu.item>
                                        @endif
                                        @if (auth()->user()?->hasRole('superadmin') && $user->hasRole('superadmin') && ! $user->isProtectedSuperAdmin() && $user->id !== auth()->id())
                                            <flux:menu.item
                                                wire:click="confirmRoleChange({{ $user->id }}, 'demote')"
                                                icon="arrow-down-circle"
                                            >Demote to Admin</flux:menu.item>
                                        @endif
                                        @if ($user->id !== auth()->id())
                                            <flux:menu.separator />
                                            <flux:menu.item
                                                wire:click="confirmDeleteUser({{ $user->id }})"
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
                            <flux:table.cell colspan="8" class="py-0">
                                <x-attendance-empty-state icon="users" title="No users found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
                </flux:table>
            </div>

        <x-attendance-pagination
            :paginator="$users"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
        </div>
    </div>

    <x-confirm-modal
        show-entangle="showResetUserPasswordModal"
        title="Reset User Password"
        confirm-label="Reset Password"
        confirm-action="proceedResetUserPassword"
        cancel-action="cancelResetUserPassword"
        variant="primary"
    >
        The default password uses the user&apos;s last name and ID/code (for example, <code class="font-mono">DelacruzGRC100</code>) and will be shown once after the reset. Continue?
    </x-confirm-modal>

    <div x-show="$wire.showAccountModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Edit user account">
        <div class="grc-modal-shell w-full max-w-2xl" x-on:click.stop>
            <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Edit User Account</h3>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Update name, role, status, and role-specific profile fields.</p>
            <form wire:submit="saveAccount" class="mt-4 space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <flux:input wire:model="accountFirstName" label="First name" maxlength="255" required />
                        <flux:error name="accountFirstName" />
                    </div>
                    <div>
                        <flux:input wire:model="accountMiddleName" label="Middle name" maxlength="255" />
                        <flux:error name="accountMiddleName" />
                    </div>
                    <div>
                        <flux:input wire:model="accountLastName" label="Last name" maxlength="255" required />
                        <flux:error name="accountLastName" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <flux:input wire:model="accountCode" label="User ID / Code" maxlength="50" required />
                        <flux:error name="accountCode" />
                    </div>
                    <div>
                        <flux:input type="email" wire:model="accountEmail" label="Email" maxlength="255" />
                        <flux:error name="accountEmail" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        @if ($accountIsSuperAdmin)
                            <flux:input value="Superadmin" label="Role" disabled />
                        @else
                            <flux:select wire:model.live="accountRole" label="Role" required>
                                <option value="">Select role</option>
                                @foreach ($accountRoleOptions as $roleValue => $roleLabel)
                                    <option value="{{ $roleValue }}">{{ str($roleLabel)->headline() }}</option>
                                @endforeach
                            </flux:select>
                        @endif
                        <flux:error name="accountRole" />
                    </div>
                    <div>
                        <flux:select wire:model="accountStatus" label="Status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </flux:select>
                        <flux:error name="accountStatus" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    @if (! in_array($accountRole, ['pastor', 'cell_group_leader'], true))
                        <div>
                            <flux:select wire:model.live="accountDepartmentId" label="Department">
                                <option value="">No department</option>
                                @foreach ($departmentOptions as $deptId => $deptName)
                                    <option value="{{ $deptId }}">{{ $deptName }}</option>
                                @endforeach
                            </flux:select>
                            <flux:error name="accountDepartmentId" />
                        </div>
                    @endif
                    @if (in_array($accountRole, ['pastor', 'cell_group_leader'], true))
                        <div>
                            <flux:input wire:model="accountChurch" label="Partner Church" placeholder="e.g., Grace Partner Church" maxlength="255" />
                            <flux:error name="accountChurch" />
                        </div>
                    @elseif ($accountRole === 'admin' && $accountIsScholarDepartment)
                        <div>
                            <flux:select wire:model="accountScholarshipPosition" label="Scholarship Position">
                                <option value="">Not assigned</option>
                                <option value="scholar_head">Scholar Head</option>
                                <option value="assistant">Scholar Assistant</option>
                            </flux:select>
                            <flux:error name="accountScholarshipPosition" />
                        </div>
                    @endif
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="closeAccountModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary">Save Account</flux:button>
                </div>
            </form>
        </div>
    </div>

    <x-confirm-modal
        show-entangle="showDeleteUserModal"
        title="Delete User Account"
        confirm-label="Delete"
        confirm-action="proceedDeleteUser"
        cancel-action="cancelDeleteUser"
        variant="danger"
    >
        Are you sure you want to delete this account? This action cannot be undone.
    </x-confirm-modal>

    <x-confirm-modal
        show-entangle="showResetUserEmailModal"
        title="Reset User Email"
        confirm-label="Reset Email"
        confirm-action="proceedResetUserEmail"
        cancel-action="cancelResetUserEmail"
        variant="primary"
    >
        This will clear the user&apos;s verified email and require them to set and verify a new email address on their next login. Continue?
    </x-confirm-modal>

    <div x-show="$wire.showCreateUserModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Add user">
        <div class="grc-modal-shell w-full max-w-2xl" x-on:click.stop>
            @php
                $createEmailOnly = in_array($createRole, ['cell_group_leader', 'pastor'], true);
            @endphp
            <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Add User</h3>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                @if ($createEmailOnly)
                    Create a {{ str($createRole)->headline() }} account using their email address (no Employee ID required).
                @else
                    Create a staff, employee, admin, or attendance station account using the queueing employee ID format (<code class="font-mono">GRCMMYY-XXX</code>).
                @endif
            </p>
            <form wire:submit="createUser" class="mt-4 space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <flux:input wire:model="createFirstName" label="First name" maxlength="255" required />
                        <flux:error name="createFirstName" />
                    </div>
                    <div>
                        <flux:input wire:model="createMiddleName" label="Middle name" maxlength="255" />
                        <flux:error name="createMiddleName" />
                    </div>
                    <div>
                        <flux:input wire:model="createLastName" label="Last name" maxlength="255" required />
                        <flux:error name="createLastName" />
                    </div>
                </div>
                <div class="grid gap-4 {{ $createEmailOnly ? 'sm:grid-cols-1' : 'sm:grid-cols-2' }}">
                    @unless ($createEmailOnly)
                        <div>
                            <flux:input wire:model="createCode" label="Employee ID" placeholder="GRC1226-001" maxlength="50" required />
                            <p class="mt-1 text-[11px] text-zinc-500 dark:text-zinc-400">Format: <code class="font-mono">GRCMMYY-XXX</code> (e.g., GRC1226-001)</p>
                            <flux:error name="createCode" />
                        </div>
                    @endunless
                    <div>
                        <flux:input type="email" wire:model="createEmail" label="Email" maxlength="255" :required="$createEmailOnly" />
                        <flux:error name="createEmail" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <flux:select wire:model.live="createRole" label="Role" required>
                            <option value="">Select role</option>
                            @foreach ($createRoleOptions as $roleValue => $roleLabel)
                                <option value="{{ $roleValue }}">{{ str($roleLabel)->headline() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="createRole" />
                    </div>
                    <div>
                        <flux:select wire:model="createDepartmentId" label="Department">
                            <option value="">No department</option>
                            @foreach ($departmentOptions as $deptId => $deptName)
                                <option value="{{ $deptId }}">{{ $deptName }}</option>
                            @endforeach
                        </flux:select>
                        @if ($createRole === 'attendance_station')
                            <p class="mt-1 text-[11px] text-emerald-600 dark:text-emerald-400">Optional. Attendance stations can record students from any department.</p>
                        @endif
                        <flux:error name="createDepartmentId" />
                    </div>
                    <div>
                        <flux:select wire:model="createStatus" label="Status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </flux:select>
                        <flux:error name="createStatus" />
                    </div>
                </div>
                @if ($createRole === 'admin')
                    <div>
                        <flux:select wire:model="createScholarshipPosition" label="Scholarship Position">
                            <option value="">Not assigned</option>
                            <option value="scholar_head">Scholar Head</option>
                            <option value="assistant">Scholar Assistant</option>
                        </flux:select>
                        <flux:error name="createScholarshipPosition" />
                    </div>
                @endif
                <div>
                    <flux:input wire:model="createChurch" label="Partner Church (optional)" placeholder="e.g., Grace Partner Church" maxlength="255" />
                    <flux:error name="createChurch" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <flux:input type="password" wire:model="createPassword" label="Password (optional)" autocomplete="new-password" />
                        <p class="mt-1 text-[11px] text-zinc-500 dark:text-zinc-400">Leave blank to auto-generate the default password.</p>
                        <flux:error name="createPassword" />
                    </div>
                    <div>
                        <flux:input type="password" wire:model="createPasswordConfirmation" label="Confirm password" autocomplete="new-password" />
                        <flux:error name="createPasswordConfirmation" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="closeCreateUserModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary">Create User</flux:button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="$wire.showImportUsersModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Import users">
        <div class="grc-modal-shell w-full max-w-xl" x-on:click.stop>
            <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">Import Users</h3>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Import cell group leaders, pastors, department heads, admins, and other staff from one file. Include a <code class="font-mono">role</code> column per row or choose a default role below.</p>
            <form wire:submit="processImportUsers" class="mt-4 space-y-4">
                <div>
                    <flux:select wire:model="importDefaultRole" label="Default Role (when role column is blank)">
                        @foreach ($importRoleOptions as $roleValue => $roleLabel)
                            <option value="{{ $roleValue }}">{{ str($roleLabel)->headline() }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="importDefaultRole" />
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Spreadsheet (.xlsx, .xls, .csv)</label>
                    <input type="file" wire:model="importFile" accept=".xlsx,.xls,.csv,.txt" class="block w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    <flux:error name="importFile" />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <flux:button type="button" size="xs" variant="outline" icon="arrow-down-tray" wire:click="downloadUsersTemplate">Excel Template</flux:button>
                    <flux:button type="button" size="xs" variant="outline" icon="arrow-down-tray" wire:click="downloadUsersCsvTemplate">CSV Template</flux:button>
                </div>

                @if ($importSummary !== null)
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs text-zinc-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                        {{ $importSummary }}
                    </div>
                @endif

                @if ($importErrors !== [])
                    <div class="max-h-40 overflow-auto rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                        <ul class="list-disc space-y-1 pl-4">
                            @foreach ($importErrors as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex justify-end gap-2 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="closeImportUsersModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="processImportUsers,importFile">Import Users</flux:button>
                </div>
            </form>
        </div>
    </div>

    @if ($showBulkDepartmentModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="bulk-dept-title" x-on:keydown.escape.window="$wire.cancelBulkDepartment()" x-on:click.self="$wire.cancelBulkDepartment()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="bulk-dept-title">Assign Department ({{ count($selectedUserIds) }})</h3>
                <form wire:submit="confirmBulkDepartment" class="mt-4 space-y-4">
                    <div>
                        <flux:select wire:model="bulkDepartmentId" label="Department" required>
                            <option value="">Select department</option>
                            @foreach ($departmentOptions as $deptId => $deptName)
                                <option value="{{ $deptId }}">{{ $deptName }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="bulkDepartmentId" />
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelBulkDepartment">Cancel</flux:button>
                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="confirmBulkDepartment">Assign Department</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showBulkRoleModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="bulk-role-title" x-on:keydown.escape.window="$wire.cancelBulkRole()" x-on:click.self="$wire.cancelBulkRole()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="bulk-role-title">Assign Role ({{ count($selectedUserIds) }})</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Superadmin accounts and your own account are skipped automatically.</p>
                <form wire:submit="confirmBulkRole" class="mt-4 space-y-4">
                    <div>
                        <flux:select wire:model="bulkRoleName" label="Primary role" required>
                            <option value="">Select role</option>
                            @foreach ($accountRoleOptions as $roleVal => $roleLabel)
                                <option value="{{ $roleVal }}">{{ str($roleLabel)->replace('_', ' ')->title() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="bulkRoleName" />
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelBulkRole">Cancel</flux:button>
                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="confirmBulkRole">Assign Role</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showBulkTeamModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="bulk-team-title" x-on:keydown.escape.window="$wire.cancelBulkTeam()" x-on:click.self="$wire.cancelBulkTeam()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="bulk-team-title">Assign to Team ({{ count($selectedUserIds) }})</h3>
                <form wire:submit="confirmBulkTeam" class="mt-4 space-y-4">
                    <div>
                        <flux:select wire:model="bulkTeamId" label="Team" required>
                            <option value="">Select team</option>
                            @foreach ($teamOptions as $teamOpt)
                                <option value="{{ $teamOpt->id }}">{{ $teamOpt->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="bulkTeamId" />
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelBulkTeam">Cancel</flux:button>
                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="confirmBulkTeam">Assign to Team</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showBulkRemoveRoleModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="bulk-remove-role-title" x-on:keydown.escape.window="$wire.cancelBulkRemoveRole()" x-on:click.self="$wire.cancelBulkRemoveRole()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="bulk-remove-role-title">Remove Role ({{ count($selectedUserIds) }})</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Superadmin accounts and your own account are skipped automatically.</p>
                <form wire:submit="confirmBulkRemoveRole" class="mt-4 space-y-4">
                    <div>
                        <flux:select wire:model="bulkRemoveRoleName" label="Role to remove" required>
                            <option value="">Select role</option>
                            @foreach ($accountRoleOptions as $roleVal => $roleLabel)
                                <option value="{{ $roleVal }}">{{ str($roleLabel)->replace('_', ' ')->title() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="bulkRemoveRoleName" />
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelBulkRemoveRole">Cancel</flux:button>
                        <flux:button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="confirmBulkRemoveRole">Remove Role</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showBulkRemoveTeamModal)
        <div class="grc-modal-backdrop z-[70]" role="dialog" aria-modal="true" aria-labelledby="bulk-remove-team-title" x-on:keydown.escape.window="$wire.cancelBulkRemoveTeam()" x-on:click.self="$wire.cancelBulkRemoveTeam()">
            <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
                <h3 id="bulk-remove-team-title">Remove from Team ({{ count($selectedUserIds) }})</h3>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Team owners are skipped automatically.</p>
                <form wire:submit="confirmBulkRemoveTeam" class="mt-4 space-y-4">
                    <div>
                        <flux:select wire:model="bulkRemoveTeamId" label="Team" required>
                            <option value="">Select team</option>
                            @foreach ($teamOptions as $teamOpt)
                                <option value="{{ $teamOpt->id }}">{{ $teamOpt->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="bulkRemoveTeamId" />
                    </div>
                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="filled" wire:click="cancelBulkRemoveTeam">Cancel</flux:button>
                        <flux:button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="confirmBulkRemoveTeam">Remove from Team</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-confirm-modal
        :show="$showBulkDeactivateUsersModal"
        title="Deactivate Selected User Accounts"
        confirm-label="Deactivate"
        confirm-action="proceedBulkDeactivateUsers"
        cancel-action="cancelBulkDeactivateUsers"
        variant="danger"
    >
        Deactivate <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ count($selectedUserIds) }}</strong> selected user account(s)? They will not be able to sign in until reactivated.
    </x-confirm-modal>

    <x-confirm-modal
        :show="$showRoleChangeConfirmModal"
        :title="$pendingRoleChangeType === 'promote' ? 'Promote to Superadmin' : ($pendingRoleChangeType === 'demote' ? 'Demote to Admin' : 'Deactivate User Account')"
        :confirm-label="$pendingRoleChangeType === 'promote' ? 'Promote' : ($pendingRoleChangeType === 'demote' ? 'Demote' : 'Deactivate')"
        confirm-action="proceedRoleChange"
        cancel-action="cancelRoleChange"
        :variant="$pendingRoleChangeType === 'promote' ? 'primary' : 'danger'"
    >
        @if ($pendingRoleChangeType === 'promote')
            Grant full Superadmin privileges to <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingRoleChangeUserName }}</strong>?
        @elseif ($pendingRoleChangeType === 'demote')
            Demote <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingRoleChangeUserName }}</strong> from Superadmin to Admin?
        @else
            Deactivate <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingRoleChangeUserName }}</strong>? They will lose access until reactivated.
        @endif
    </x-confirm-modal>

    <x-confirm-modal
        show-entangle="showDeleteSelectedUsersModal"
        title="Delete Selected User Accounts"
        confirm-label="Delete Selected"
        confirm-action="proceedDeleteSelectedUsers"
        cancel-action="cancelDeleteSelectedUsers"
        variant="danger"
    >
        Delete {{ count($selectedUserIds) }} selected user account(s)? Protected superadmin and your own account are never deleted.
    </x-confirm-modal>

    <x-temp-password-modal :password="$generatedPassword" />
</div>


