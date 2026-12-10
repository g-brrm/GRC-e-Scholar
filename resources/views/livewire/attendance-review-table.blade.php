<div
    x-data="{
        showSessionModal: $wire.entangle('showSessionModal'),
        showSessionScannerModal: $wire.entangle('showSessionScannerModal'),
        showAssignScannerModal: $wire.entangle('showAssignScannerModal'),
        showRevokeModal: $wire.entangle('showRevokeModal'),
        showScheduleModal: $wire.entangle('showScheduleModal'),
        showDeleteScheduleModal: $wire.entangle('showDeleteScheduleModal'),
        showScheduleAttendanceModal: $wire.entangle('showScheduleAttendanceModal'),
    }"
    class="w-full min-w-0"
>
    <section class="mb-4 grid gap-4 md:grid-cols-2 lg:grid-cols-3" aria-label="Fellowship and caregroup summary">
        @php
            $recordCollection = $records->getCollection();
            $fellowshipCount = $recordCollection->where('context', 'fellowship')->count();
            $caregroupCount = $recordCollection->where('context', 'caregroup')->count();
        @endphp
        @foreach ([
            ['label' => 'Total records', 'value' => $records->total(), 'icon' => 'clipboard-document-list', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Fellowship items (page)', 'value' => $fellowshipCount, 'icon' => 'user-group', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Caregroup items (page)', 'value' => $caregroupCount, 'icon' => 'heart', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ] as $stat)
            <section class="admin-stat" wire:key="attendance-review-stat-{{ $loop->index }}">
                <div class="admin-stat-inline">
                    <div class="admin-stat-icon {{ $stat['iconClass'] }}">
                        <flux:icon :name="$stat['icon']" class="size-5" />
                    </div>
                    <div>
                        <div class="admin-stat-value">{{ number_format($stat['value']) }}</div>
                        <div class="admin-stat-label">{{ $stat['label'] }}</div>
                    </div>
                </div>
            </section>
        @endforeach
    </section>

    <div class="admin-card admin-table-panel mt-4 w-full min-w-0">
    <div class="admin-card-head flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="admin-card-title">Attendance Records</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                {{ $contextLabel }} in one table.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($canManageSchedules)
                <flux:button type="button" size="sm" variant="primary" icon="plus" x-on:click="showScheduleModal = true" wire:click="openScheduleForm">
                    Add Schedule
                </flux:button>
            @endif
            @if ($canManageSessions)
                <flux:button type="button" size="sm" variant="primary" icon="plus" wire:click="openSessionModal">
                    Add session
                </flux:button>
            @endif
            @if ($canManageScanners)
                <flux:button type="button" size="sm" variant="outline" icon="plus" wire:click="openAssignScannerModal">
                    Add scanner
                </flux:button>
            @endif
        </div>
    </div>

    <div class="flex min-w-0 flex-wrap items-center gap-2 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
        @if ($canReviewFellowship || $canManageSessions || $canManageSchedules)
            <flux:button type="button" size="sm" wire:click="setContext('all')" :variant="$context === 'all' ? 'primary' : 'outline'">All</flux:button>
        @endif
        @if ($canManageSchedules)
            <flux:button type="button" size="sm" wire:click="setContext('schedule')" :variant="$context === 'schedule' ? 'primary' : 'outline'">Activities</flux:button>
        @endif
        @if ($canReviewFellowship || $canManageSessions)
            <flux:button type="button" size="sm" wire:click="setContext('fellowship')" :variant="$context === 'fellowship' ? 'primary' : 'outline'">Fellowship</flux:button>
        @endif
        @if ($canReviewCaregroup || $canManageSessions)
            <flux:button type="button" size="sm" wire:click="setContext('caregroup')" :variant="$context === 'caregroup' ? 'primary' : 'outline'">Caregroup</flux:button>
        @endif

        <div class="ms-auto w-full min-w-0 sm:w-auto sm:min-w-56 sm:max-w-sm">
            <flux:input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name, ID, activity..."
                icon="magnifying-glass"
                size="sm"
                aria-label="Search attendance records"
            />
        </div>
    </div>

    <div class="grid min-w-0 gap-3 border-b border-zinc-200 px-5 py-3 sm:grid-cols-2 lg:grid-cols-4 dark:border-zinc-800">
        <flux:select wire:model.live="academicTermFilter" label="Academic term" aria-label="Filter records by academic term" class="min-w-0">
            <option value="">All academic terms</option>
            @foreach ($academicTerms as $term)
                <option value="{{ $term->id }}">{{ $term->label }}</option>
            @endforeach
        </flux:select>
        <flux:input type="date" wire:model.live="dateFrom" label="Start date" aria-label="Filter records from this date" class="min-w-0" />
        <flux:input type="date" wire:model.live="dateTo" label="End date" aria-label="Filter records through this date" class="min-w-0" />
        <div class="flex items-end sm:col-span-2 lg:col-span-1">
            <flux:button type="button" size="sm" variant="ghost" wire:click="clearFilters">Clear filters</flux:button>
        </div>
    </div>
    @error('dateFrom') <flux:error name="dateFrom" class="px-5 pt-3" /> @enderror
    @error('dateTo') <flux:error name="dateTo" class="px-5 pt-3" /> @enderror

    @error('records')
        <div class="mx-5 mt-4 rounded-xl border border-rose-400/45 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</div>
    @enderror

    <div class="w-full min-w-0 overflow-x-auto scrollbar-hide">
        <flux:table class="w-full min-w-full text-sm">
            <flux:table.columns>
                <flux:table.column>Context</flux:table.column>
                <flux:table.column>Record</flux:table.column>
                <flux:table.column>Detail</flux:table.column>
                <flux:table.column>Date</flux:table.column>
                <flux:table.column align="center">Status</flux:table.column>
                <flux:table.column class="w-28 text-right">Actions</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($records as $record)
                    <flux:table.row wire:key="attendance-record-{{ $record->kind }}-{{ $record->record_id }}">
                        <flux:table.cell>
                            <flux:badge size="sm" :color="match ($record->context) {
                                'fellowship' => 'sky',
                                'caregroup' => 'emerald',
                                'schedule' => 'violet',
                                default => 'zinc',
                            }">
                                {{ match ($record->context) {
                                    'fellowship' => 'Fellowship',
                                    'caregroup' => 'Caregroup',
                                    'schedule' => 'Activity',
                                    default => 'Scanner',
                                } }}
                            </flux:badge>
                        </flux:table.cell>

                        <flux:table.cell>
                            @if ($record->kind === 'schedule')
                                <button
                                    type="button"
                                    wire:click="openScheduleDetails({{ $record->record_id }})"
                                    class="text-left font-semibold text-zinc-900 hover:text-sky-600 focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-500 dark:text-zinc-100 dark:hover:text-sky-300"
                                >{{ $record->primary_label }}</button>
                            @else
                                <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $record->primary_label }}</div>
                            @endif
                            <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $record->secondary_label ?: 'No account ID' }}</div>
                        </flux:table.cell>

                        <flux:table.cell>
                            @if ($record->kind === 'session')
                                <div>{{ $record->detail ?? 'Attendance session' }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $record->extra }} scanner{{ (int) $record->extra === 1 ? '' : 's' }}
                                </div>
                            @elseif ($record->kind === 'scanner')
                                <div>Scanner · {{ $record->extra }}</div>
                            @elseif ($record->kind === 'schedule')
                                <div>{{ $record->detail }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ (int) $record->flag }}/{{ (int) $record->extra }} present</div>
                            @else
                                <div>{{ $record->detail }}</div>
                            @endif
                        </flux:table.cell>

                        <flux:table.cell class="whitespace-nowrap">
                            {{ $record->record_date ? \Illuminate\Support\Carbon::parse($record->record_date)->format('M d, Y') : '—' }}
                        </flux:table.cell>

                        <flux:table.cell align="center">
                            @if ($record->kind === 'session')
                                <flux:badge size="sm" :color="$record->state === 'open' ? 'green' : 'zinc'">
                                    {{ ucfirst($record->state) }}
                                </flux:badge>
                            @elseif ($record->kind === 'scanner')
                                <flux:badge size="sm" color="blue">Assigned</flux:badge>
                            @elseif ($record->kind === 'schedule')
                                <flux:badge size="sm" :color="(int) $record->flag > 0 ? 'green' : 'zinc'">
                                    {{ (int) $record->flag > 0 ? 'Recorded' : 'No records' }}
                                </flux:badge>
                            @else
                                <flux:badge size="sm" :color="$record->flag ? 'green' : 'zinc'">
                                    {{ $record->flag ? 'Attended' : 'Absent' }}
                                </flux:badge>
                            @endif
                        </flux:table.cell>

                        <flux:table.cell data-col="actions" class="w-28 whitespace-nowrap text-right">
                            @if ($record->kind === 'session' && $record->state !== 'open')
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">Closed</span>
                            @else
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline" aria-label="Record actions">Actions</flux:button>
                                    <flux:menu>
                                        @if ($record->kind === 'fellowship' || $record->kind === 'caregroup')
                                            <flux:menu.item wire:click="verify('{{ $record->kind }}', {{ $record->record_id }})" icon="check-circle">Verify attendance</flux:menu.item>
                                            <flux:menu.item wire:click="reject('{{ $record->kind }}', {{ $record->record_id }})" icon="flag" variant="danger">Flag for follow-up</flux:menu.item>
                                        @elseif ($record->kind === 'session')
                                            <flux:menu.item wire:click="openSessionScannerModal({{ $record->record_id }})" icon="qr-code">Assign scanner</flux:menu.item>
                                            <flux:menu.item wire:click="closeAttendanceSession({{ $record->record_id }})" icon="lock-closed" variant="danger">Close session</flux:menu.item>
                                        @elseif ($record->kind === 'scanner')
                                            <flux:menu.item x-on:click="showRevokeModal = true" wire:click="confirmRevokeScanner({{ $record->record_id }}, '{{ $record->extra }}')" icon="x-circle" variant="danger">Revoke access</flux:menu.item>
                                        @elseif ($record->kind === 'schedule')
                                            <flux:menu.item x-on:click="showScheduleAttendanceModal = true" wire:click="openScheduleAttendance({{ $record->record_id }})" icon="check-circle">View attendance</flux:menu.item>
                                            <flux:menu.item x-on:click="showScheduleModal = true" wire:click="openScheduleForm({{ $record->record_id }})" icon="pencil-square">Edit activity</flux:menu.item>
                                            <flux:menu.item x-on:click="showDeleteScheduleModal = true" wire:click="confirmDeleteSchedule({{ $record->record_id }})" icon="trash" variant="danger">Delete activity</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="py-0">
                            <x-attendance-empty-state
                                icon="check-circle"
                                title="Nothing pending in this context."
                            />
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

    {{-- Create attendance session --}}
    <div x-show="showSessionModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Create attendance session">
        <div class="grc-modal-shell w-full max-w-2xl" x-on:click.stop>
            <flux:heading size="lg">Create attendance session</flux:heading>
            <flux:subheading class="mt-1">Choose one context. The same student QR is resolved, but records stay in that context only.</flux:subheading>
            <form wire:submit="saveSession" class="mt-6 space-y-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model.live="sessionContext" label="Context" required>
                        <option value="caregroup">Caregroup</option>
                        <option value="fellowship">Fellowship</option>
                    </flux:select>
                    <flux:select wire:model="academicTermId" label="Academic term" required>
                        <option value="">Select a term</option>
                        @foreach ($academicTerms as $term)
                            <option value="{{ $term->id }}">{{ $term->label }}</option>
                        @endforeach
                    </flux:select>
                </div>
                @if ($sessionContext === 'fellowship')
                    <flux:select wire:model="fellowshipScheduleId" label="Fellowship schedule" required>
                        <option value="">Select a Fellowship schedule</option>
                        @foreach ($fellowshipSchedules as $schedule)
                            <option value="{{ $schedule->id }}">{{ $schedule->title }} · {{ $schedule->academicTerm?->label }} · {{ $schedule->scheduled_date?->format('M d, Y') }}</option>
                        @endforeach
                    </flux:select>
                @endif
                <flux:input wire:model="sessionTitle" label="Session title" placeholder="Caregroup November 10" required />
                <flux:input type="date" wire:model="meetingDate" label="Meeting date" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input type="datetime-local" wire:model="opensAt" label="Opens at (Manila)" required />
                    <flux:input type="datetime-local" wire:model="closesAt" label="Closes at (Manila)" required />
                </div>
                @error('sessionContext') <flux:error name="sessionContext" /> @enderror
                @error('academicTermId') <flux:error name="academicTermId" /> @enderror
                @error('fellowshipScheduleId') <flux:error name="fellowshipScheduleId" /> @enderror
                @error('closesAt') <flux:error name="closesAt" /> @enderror
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeSessionModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveSession">Create session</flux:button>
                </div>
            </form>
        </div>
    </div>

    {{-- Assign scanner to a session --}}
    <div x-show="showSessionScannerModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Assign session scanner">
        <div class="grc-modal-shell w-full max-w-xl" x-on:click.stop>
            <flux:heading size="lg">Assign session scanner</flux:heading>
            <flux:subheading class="mt-1">Only active Cell Leaders, Pastors, or Employees may be assigned.</flux:subheading>
            <form wire:submit="assignSessionScanner" class="mt-6 space-y-5">
                <flux:select wire:model="scannerId" label="Scanner" required>
                    <option value="">Select a scanner</option>
                    @foreach ($scannerOptions as $scanner)
                        <option value="{{ $scanner->id }}">{{ $scanner->name }} · {{ $scanner->user_code }}</option>
                    @endforeach
                </flux:select>
                @error('scannerId') <flux:error name="scannerId" /> @enderror
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeSessionScannerModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="assignSessionScanner">Assign scanner</flux:button>
                </div>
            </form>
        </div>
    </div>

    {{-- Assign an employee as a scanner --}}
    <div x-show="showAssignScannerModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Add scanner access">
        <div class="grc-modal-shell w-full max-w-xl" x-on:click.stop>
            <flux:heading size="lg">Add scanner access</flux:heading>
            <flux:subheading class="mt-1">Appoint an active employee for SA or Housekeeping scanning.</flux:subheading>
            <form wire:submit="assignScannerEmployee" class="mt-6 space-y-5">
                <flux:select wire:model="scannerUserId" label="Employee" required>
                    <option value="">Select an employee</option>
                    @foreach ($employeeOptions as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->name }} · {{ $employee->user_code ?: 'No account ID' }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="assignmentArea" label="Scanning area" required>
                    @foreach ($assignmentAreas as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
                @error('scannerUserId') <flux:error name="scannerUserId" /> @enderror
                @error('assignmentArea') <flux:error name="assignmentArea" /> @enderror
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeAssignScannerModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="assignScannerEmployee">Save scanner</flux:button>
                </div>
            </form>
        </div>
    </div>

    {{-- Create or edit a fellowship activity --}}
    <div x-show="showScheduleModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Fellowship activity form">
        <div class="grc-modal-shell w-full max-w-xl" x-on:click.stop>
            <flux:heading size="lg">{{ $isEditingSchedule ? 'Edit activity' : 'Create activity' }}</flux:heading>
            <flux:subheading class="mt-1">Activities carry their own pastors, caregroups, and attendance.</flux:subheading>
            <form wire:submit="saveSchedule" class="mt-6 space-y-5">
                <flux:input wire:model="scheduleTitle" label="Title" placeholder="Weekly Fellowship" required />
                <flux:input type="date" wire:model="scheduleDate" label="Date" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input type="time" wire:model="scheduleStartTime" label="Start time" required />
                    <flux:input type="time" wire:model="scheduleEndTime" label="End time" required />
                </div>
                <flux:input wire:model="scheduleLocation" label="Location" placeholder="Room 101" required />
                @error('scheduleTitle') <flux:error name="scheduleTitle" /> @enderror
                @error('scheduleDate') <flux:error name="scheduleDate" /> @enderror
                @error('scheduleStartTime') <flux:error name="scheduleStartTime" /> @enderror
                @error('scheduleEndTime') <flux:error name="scheduleEndTime" /> @enderror
                @error('scheduleLocation') <flux:error name="scheduleLocation" /> @enderror
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" x-on:click="showScheduleModal = false" wire:click="closeScheduleForm">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveSchedule">
                        {{ $isEditingSchedule ? 'Update activity' : 'Create activity' }}
                    </flux:button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete activity confirmation --}}
    <div x-show="showDeleteScheduleModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="delete-schedule-title">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h2 id="delete-schedule-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete activity?</h2>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Its attendance records go with it. Remove the caregroups first to keep the structure.</p>
            @error('deleteSchedule') <p class="mt-2 text-sm text-rose-500">{{ $message }}</p> @enderror
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" x-on:click="showDeleteScheduleModal = false" wire:click="cancelDeleteSchedule">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedDeleteSchedule">Delete activity</flux:button>
            </div>
        </div>
    </div>

    {{-- Activity attendance --}}
    <div x-show="showScheduleAttendanceModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Activity attendance">
        <div class="grc-modal-shell w-full max-w-3xl" x-on:click.stop>
            <flux:heading size="lg">Activity attendance</flux:heading>
            <flux:subheading class="mt-1">Tick a scholar to record presence, then verify the record.</flux:subheading>
            @error('scheduleAttendance') <flux:error name="scheduleAttendance" class="mt-3" /> @enderror
            <div class="mt-5 max-h-[60vh] overflow-y-auto">
                <flux:table class="min-w-full text-sm">
                    <flux:table.columns>
                        <flux:table.column>Scholar</flux:table.column>
                        <flux:table.column align="center">Attended</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($scheduleAttendanceRecords as $record)
                            <flux:table.row wire:key="schedule-attendance-{{ $record['user_id'] }}">
                                <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $record['student_name'] }}</flux:table.cell>
                                <flux:table.cell align="center">
                                    <input
                                        type="checkbox"
                                        {{ $record['attended'] ? 'checked' : '' }}
                                        wire:click="toggleScheduleAttendance({{ $record['user_id'] }})"
                                        class="size-4 rounded border-zinc-300 text-sky-500 focus:ring-sky-500"
                                    >
                                </flux:table.cell>
                                <flux:table.cell>
                                    @if ($record['verified_by'])
                                        <flux:badge size="sm" color="green">Verified</flux:badge>
                                    @elseif ($record['id'])
                                        <flux:button type="button" size="xs" variant="ghost" wire:click="verifyScheduleAttendance({{ $record['id'] }})">Verify</flux:button>
                                    @else
                                        <flux:badge size="sm" color="zinc">Unverified</flux:badge>
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="3" class="py-0">
                                    <x-attendance-empty-state icon="users" title="No scholars found." />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>
            <div class="mt-5 flex justify-end">
                <flux:button type="button" variant="ghost" x-on:click="showScheduleAttendanceModal = false" wire:click="closeScheduleAttendance">Close</flux:button>
            </div>
        </div>
    </div>

    {{-- Revoke confirmation --}}
    <div x-show="showRevokeModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="revoke-scanner-title">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h2 id="revoke-scanner-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Revoke scanner assignment?</h2>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">The employee will no longer be assigned to this scholarship scanning area.</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="cancelRevokeScanner">Cancel</flux:button>
                <flux:button type="button" variant="danger" wire:click="proceedRevokeScanner">Revoke assignment</flux:button>
            </div>
        </div>
    </div>
</div>
