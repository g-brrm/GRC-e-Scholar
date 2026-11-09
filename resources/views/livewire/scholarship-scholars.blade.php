<div
    x-data="{
        showEditModal: $wire.entangle('showEditModal'),
        showAttendanceOverrideModal: $wire.entangle('showAttendanceOverrideModal'),
        showResetScholarPasswordModal: $wire.entangle('showResetScholarPasswordModal'),
    }"
    class="admin-page"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Scholarship Workspace</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 0 1 0 1.06L8.28 15.22 3.03 9.97a.75.75 0 1 1 1.06-1.06L8.81 13.63l4.19-4.19-4.19-4.19a.75.75 0 0 1 1.06-1.06l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L13.75 10 8.5 4.75a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Student Records</span>
    </div>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Student Records</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Keep the scholar record in one place and correct attendance when needed.</p>
        </div>
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Search name, student ID, email"
            aria-label="Search student records"
            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-800 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 sm:w-80"
        >
    </div>

    <div class="admin-card admin-table-panel mt-4">
        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-[2300px] text-sm">
                <flux:table.columns>
                    <flux:table.column>Student ID</flux:table.column>
                    <flux:table.column>Student Name</flux:table.column>
                    <flux:table.column>Course</flux:table.column>
                    <flux:table.column>Year Level</flux:table.column>
                    <flux:table.column>Gender</flux:table.column>
                    <flux:table.column>Faction</flux:table.column>
                    <flux:table.column>Scholarship</flux:table.column>
                    <flux:table.column>Type</flux:table.column>
                    <flux:table.column>Duty Type</flux:table.column>
                    <flux:table.column>Contact No</flux:table.column>
                    <flux:table.column>Address</flux:table.column>
                    <flux:table.column>Email</flux:table.column>
                    <flux:table.column>Church</flux:table.column>
                    <flux:table.column>Fellowship</flux:table.column>
                    <flux:table.column>Caregroup</flux:table.column>
                    <flux:table.column>Gratis</flux:table.column>
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($scholars as $scholar)
                        <flux:table.row wire:key="scholar-{{ $scholar->id }}">
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->user_code ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap font-semibold text-zinc-900 dark:text-zinc-100">{{ $scholar->name ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->course_program ?: $scholar->department?->name ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->year_level ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->gender ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->faction ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->scholarship_value ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->scholarship_type ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->duty_type ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->contact_no ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="max-w-[220px] truncate" title="{{ $scholar->address }}">{{ $scholar->address ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->email ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->church ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->fellowship ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->caregroup ?: '-' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $scholar->gratis ?: '-' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:dropdown position="bottom">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item
                                            x-on:click="showEditModal = true"
                                            wire:click="openEditModal({{ $scholar->id }})"
                                            icon="pencil-square"
                                        >Edit Student Record</flux:menu.item>
                                        <flux:menu.item
                                            x-on:click="showAttendanceOverrideModal = true"
                                            wire:click="openAttendanceOverrideModal({{ $scholar->id }})"
                                            icon="clock"
                                        >Correct Attendance</flux:menu.item>
                                        @if (auth()->user()?->hasRole('superadmin'))
                                            <flux:menu.item
                                                x-on:click="showResetScholarPasswordModal = true"
                                                wire:click="confirmResetScholarPassword({{ $scholar->id }})"
                                                icon="key"
                                            >Reset Password</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="17" class="py-0">
                                <x-attendance-empty-state icon="users" title="No student records found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination
            :paginator="$scholars"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
    </div>

    <div x-show="showResetScholarPasswordModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="reset-scholar-password-title">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md">
            <h2 id="reset-scholar-password-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Reset Scholar Password</h2>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">The default password uses the scholar&apos;s last name and ID/code (for example, <code class="font-mono">delacruzGRC100</code>) and will be shown once after the reset. Continue?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showResetScholarPasswordModal = false" wire:click="cancelResetScholarPassword">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="proceedResetScholarPassword">Reset Password</flux:button>
            </div>
        </div>
    </div>

    <div x-show="showAttendanceOverrideModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="attendance-override-title">
        <div class="grc-modal-shell max-w-xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="attendance-override-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Correct Attendance</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Use this when a student missed the department scanner. The correction is recorded with your reason.</p>
                </div>
                <flux:button type="button" variant="ghost" icon="x-mark" aria-label="Close" x-on:click="showAttendanceOverrideModal = false" wire:click="closeAttendanceOverrideModal" />
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <flux:input type="date" wire:model="overrideLogDate" label="Attendance date" required />
                <flux:input type="time" wire:model="overrideTimeIn" label="Time in" required />
                <flux:input type="time" wire:model="overrideTimeOut" label="Time out" />
                <div class="sm:col-span-2">
                    <flux:textarea wire:model="overrideReason" label="Reason" rows="3" maxlength="255" placeholder="Example: department scanner unavailable" required />
                </div>
            </div>

            <div class="mt-2 grid gap-1">
                <flux:error name="overrideLogDate" />
                <flux:error name="overrideTimeIn" />
                <flux:error name="overrideTimeOut" />
                <flux:error name="overrideReason" />
            </div>

            <div class="mt-6 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showAttendanceOverrideModal = false" wire:click="closeAttendanceOverrideModal">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="saveAttendanceOverride" wire:loading.attr="disabled" wire:target="saveAttendanceOverride">Save correction</flux:button>
            </div>
        </div>
    </div>

    <div x-show="showEditModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="edit-scholar-title">
        <div class="grc-modal-shell max-h-[90vh] max-w-5xl overflow-y-auto">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="edit-scholar-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Edit Student Record</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Student profile fields are editable here. Account roles and passwords stay under Superadmin.</p>
                </div>
                <flux:button type="button" variant="ghost" icon="x-mark" aria-label="Close" x-on:click="showEditModal = false" wire:click="closeEditModal" />
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="studentId" label="Student ID" />
                <flux:select wire:model="status" label="Status" required>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </flux:select>
                <flux:input wire:model="firstName" label="First name" required />
                <flux:input wire:model="middleName" label="Middle name" />
                <flux:input wire:model="lastName" label="Last name" />
                <flux:input wire:model="email" type="email" label="Email" />
                <flux:input wire:model="courseProgram" label="Course" />
                <flux:input wire:model="yearLevel" label="Year level" />
                <flux:input wire:model="gender" label="Gender" />
                <flux:input wire:model="faction" label="Faction" />
                <flux:input wire:model="scholarshipValue" label="Scholarship" />
                <flux:input wire:model="scholarshipType" label="Type" />
                <flux:input wire:model="dutyType" label="Duty type" />
                <flux:input wire:model="contactNo" label="Contact no." />
                <flux:input wire:model="church" label="Church" />
                <flux:input wire:model="fellowship" label="Fellowship" />
                <flux:input wire:model="caregroup" label="Caregroup" />
                <flux:input wire:model="gratis" label="Gratis" />
                <div class="sm:col-span-2">
                    <flux:textarea wire:model="address" label="Address" rows="3" />
                </div>
            </div>

            <div class="mt-2 grid gap-1 sm:grid-cols-2">
                @foreach ([
                    'studentId',
                    'firstName',
                    'middleName',
                    'lastName',
                    'email',
                    'courseProgram',
                    'yearLevel',
                    'gender',
                    'faction',
                    'scholarshipValue',
                    'scholarshipType',
                    'dutyType',
                    'contactNo',
                    'address',
                    'church',
                    'fellowship',
                    'caregroup',
                    'gratis',
                    'status',
                ] as $field)
                    <flux:error name="{{ $field }}" />
                @endforeach
            </div>

            <div class="mt-6 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showEditModal = false" wire:click="closeEditModal">Cancel</flux:button>
                <flux:button type="button" variant="primary" wire:click="saveScholar" wire:loading.attr="disabled" wire:target="saveScholar">Save changes</flux:button>
            </div>
        </div>
    </div>

    <x-temp-password-modal :password="$generatedPassword" />
</div>
