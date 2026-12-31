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
    @php
        $isCellLeader = auth()->user()?->hasRole('cell_group_leader');
        $recordCollection = $records->getCollection();
        $fellowshipCount = $recordCollection->where('context', 'fellowship')->count();
        $caregroupCount = $recordCollection->where('context', 'caregroup')->count();
        $attendedCount = $recordCollection->where('flag', true)->count();
        $unverifiedCount = $recordCollection->where('flag', false)->count();
    @endphp

    @if ($isCellLeader)
        <div class="space-y-3 lg:hidden" data-mobile-caregroup-queue>
            <div class="flex items-center gap-2">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search member"
                    aria-label="Search attendance records"
                    class="min-h-10 min-w-0 flex-1 rounded-xl border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                >
                <a
                    href="{{ route('scholarship.attendance.terminal') }}"
                    wire:navigate
                    class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-xl bg-[#AB0A0A] px-3.5 text-xs font-semibold text-white transition active:scale-[0.98]"
                >
                    Scan QR
                </a>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div class="rounded-xl bg-zinc-100 p-2.5 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Total</div>
                    <div class="mt-0.5 text-lg font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $records->total() }}</div>
                </div>
                <div class="rounded-xl bg-zinc-100 p-2.5 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Attended</div>
                    <div class="mt-0.5 text-lg font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $attendedCount }}</div>
                </div>
                <div class="rounded-xl bg-zinc-100 p-2.5 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Absent</div>
                    <div class="mt-0.5 text-lg font-semibold tabular-nums text-amber-600 dark:text-amber-400">{{ $unverifiedCount }}</div>
                </div>
            </div>

            <section class="admin-card overflow-hidden">
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($records as $record)
                        <div wire:key="mobile-attendance-record-{{ $record->kind }}-{{ $record->record_id }}" class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3.5">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $record->primary_label }}</div>
                                <div class="mt-0.5 truncate text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $record->record_date ? \Illuminate\Support\Carbon::parse($record->record_date)->format('M d') : '—' }} · {{ $record->secondary_label ?: 'No ID' }}
                                </div>
                            </div>
                            @if ($record->kind === 'caregroup' || $record->kind === 'fellowship')
                                @if ($record->flag)
                                    <span class="shrink-0 text-xs font-medium text-emerald-600 dark:text-emerald-400">Verified</span>
                                @else
                                    <button
                                        type="button"
                                        wire:click="verify('{{ $record->kind }}', {{ $record->record_id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="verify"
                                        class="shrink-0 rounded-lg bg-[#AB0A0A] px-3 py-1.5 text-xs font-semibold text-white transition active:scale-[0.98]"
                                    >
                                        Verify
                                    </button>
                                @endif
                            @endif
                        </div>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">
                            Nothing pending in this context.
                        </div>
                    @endforelse
                </div>
                <x-attendance-pagination
                    :paginator="$records"
                    class="border-t border-zinc-200 px-3.5 py-3 dark:border-zinc-800"
                />
            </section>
        </div>
    @endif

    <div class="{{ $isCellLeader ? 'hidden lg:block' : '' }}">
    <x-admin-stat-strip
        label="Fellowship and caregroup summary"
        key-prefix="attendance-review-stat"
        :stats="[
            ['label' => 'Total records', 'value' => $records->total(), 'icon' => 'clipboard-document-list', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Fellowship items (page)', 'value' => $fellowshipCount, 'icon' => 'user-group', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Caregroup items (page)', 'value' => $caregroupCount, 'icon' => 'heart', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ]"
    />

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Attendance records filters">
        <div class="admin-filters-label">Filters</div>
        @error('bulk')
            <p role="alert" class="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <label class="sr-only" for="attendance-review-search">Search attendance records</label>
            <input
                id="attendance-review-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search name, ID, activity"
                aria-label="Search attendance records"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
            <label class="sr-only" for="attendance-review-context">Filter by context</label>
            <select
                id="attendance-review-context"
                wire:model.live="context"
                aria-label="Filter by context"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                @if (! $schedulesOnly && ($canReviewFellowship || $canManageSessions || $canManageSchedules))
                    <option value="all">All contexts</option>
                @endif
                @if ($canManageSchedules)
                    <option value="schedule">Activities</option>
                @endif
                @if (! $schedulesOnly && ($canReviewFellowship || $canManageSessions))
                    <option value="fellowship">Fellowship</option>
                @endif
                @if (! $schedulesOnly && ($canReviewCaregroup || $canManageSessions))
                    <option value="caregroup">Caregroup</option>
                @endif
            </select>
            <label class="sr-only" for="attendance-review-term">Filter records by academic term</label>
            <select
                id="attendance-review-term"
                wire:model.live="academicTermFilter"
                aria-label="Filter records by academic term"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                <option value="">All academic terms</option>
                @foreach ($academicTerms as $term)
                    <option value="{{ $term->id }}">{{ $term->label }}</option>
                @endforeach
            </select>
            <input
                type="date"
                wire:model.live="dateFrom"
                aria-label="Filter records from this date"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
            <input
                type="date"
                wire:model.live="dateTo"
                aria-label="Filter records through this date"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
            <select
                wire:model.live="locationFilter"
                aria-label="Filter by partner church"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                <option value="all">All Partner Churches</option>
                @foreach ($scheduleLocations as $church)
                    <option value="{{ $church }}">{{ $church }}</option>
                @endforeach
            </select>
        </div>
        @error('dateFrom') <flux:error name="dateFrom" class="mt-2" /> @enderror
        @error('dateTo') <flux:error name="dateTo" class="mt-2" /> @enderror
        @error('records')
            <div class="mt-3 rounded-xl border border-rose-400/45 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</div>
        @enderror
    </section>

    <div class="admin-card admin-table-panel mt-4 w-full min-w-0">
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
                                <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                    <flux:badge size="sm" :color="$record->flag ? 'green' : 'zinc'">
                                        {{ $record->flag ? 'Attended' : 'Absent' }}
                                    </flux:badge>
                                    @if ($record->record_date && ! $record->flag)
                                        <x-review.days-waiting-badge :since="$record->record_date" />
                                    @endif
                                </div>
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
                                            <flux:menu.item wire:click="verify('{{ $record->kind }}', {{ $record->record_id }})" wire:loading.attr="disabled" wire:target="verify" icon="check-circle">Verify attendance</flux:menu.item>
                                            <flux:menu.item wire:click="confirmRejectRecord('{{ $record->kind }}', {{ $record->record_id }})" icon="flag" variant="danger">Flag for follow-up</flux:menu.item>
                                        @elseif ($record->kind === 'session')
                                            <flux:menu.item wire:click="openSessionScannerModal({{ $record->record_id }})" icon="qr-code">Assign scanner</flux:menu.item>
                                            <flux:menu.item wire:click="closeAttendanceSession({{ $record->record_id }})" wire:loading.attr="disabled" wire:target="closeAttendanceSession" icon="lock-closed" variant="danger">Close session</flux:menu.item>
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
    </div>

    {{-- Create attendance session --}}
    <div x-show="showSessionModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Create attendance session">
        <div class="grc-modal-shell w-full max-w-2xl" x-on:click.stop>
            <flux:heading size="lg">Create attendance session</flux:heading>
            <flux:subheading class="mt-1">Create a Fellowship attendance session linked to a Fellowship schedule.</flux:subheading>
            <form wire:submit="saveSession" class="mt-6 space-y-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model.live="sessionContext" label="Context" required>
                        <option value="fellowship">Fellowship</option>
                    </flux:select>
                    <flux:select wire:model="academicTermId" label="Academic term" required>
                        <option value="">Select a term</option>
                        @foreach ($academicTerms as $term)
                            <option value="{{ $term->id }}">{{ $term->label }}</option>
                        @endforeach
                    </flux:select>
                </div>
                @if ($showSessionModal && $sessionContext === 'fellowship')
                    <flux:select wire:model="fellowshipScheduleId" label="Fellowship schedule" required>
                        <option value="">Select a Fellowship schedule</option>
                        @foreach ($fellowshipSchedules as $schedule)
                            <option value="{{ $schedule->id }}">{{ $schedule->title }} · {{ $schedule->academicTerm?->label }} · {{ $schedule->scheduled_date?->format('M d, Y') }}</option>
                        @endforeach
                    </flux:select>
                @endif
                <flux:input wire:model="sessionTitle" label="Session title" placeholder="Fellowship November 10" required />
                <flux:input type="date" wire:model="meetingDate" label="Meeting date" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input type="datetime-local" wire:model="opensAt" label="Opens at (Manila)" required />
                    <flux:input type="datetime-local" wire:model="closesAt" label="Closes at (Manila)" required />
                </div>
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
            <flux:subheading class="mt-1">Activities carry their own partner church, location, and fellowship attendance.</flux:subheading>
            <form wire:submit="saveSchedule" class="mt-6 space-y-5">
                <flux:input wire:model="scheduleTitle" label="Title" placeholder="Weekly Fellowship" required />
                <flux:input type="date" wire:model="scheduleDate" label="Date" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input type="time" wire:model="scheduleStartTime" label="Start time" required />
                    <flux:input type="time" wire:model="scheduleEndTime" label="End time" required />
                </div>
                <flux:select wire:model="scheduleChurch" label="Partner Church">
                    <option value="">Select partner church</option>
                    @foreach ($scheduleLocations as $church)
                        <option value="{{ $church }}">{{ $church }}</option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="scheduleLocation" label="Location" placeholder="Room 101 / Venue" required />
                @unless ($isEditingSchedule)
                    <label class="flex items-center gap-2.5 text-sm text-zinc-700 dark:text-zinc-300">
                        <input type="checkbox" wire:model="repeatWeeklyUntilSemesterEnd" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950">
                        <span>Repeat weekly until end of semester</span>
                    </label>
                @endunless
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
                <flux:button type="button" variant="danger" wire:click="proceedDeleteSchedule" wire:loading.attr="disabled" wire:target="proceedDeleteSchedule">Delete activity</flux:button>
            </div>
        </div>
    </div>

    {{-- Activity attendance --}}
    <div x-show="showScheduleAttendanceModal" x-cloak x-data="{ attendanceSearch: '' }" class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Activity attendance">
        <div class="grc-modal-shell grc-activity-attendance-modal w-full" x-on:click.stop>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <flux:heading size="lg">Activity attendance</flux:heading>
                    <flux:subheading class="mt-1">Search by scholar name or Student ID. Ticking Attended automatically verifies the record.</flux:subheading>
                </div>
                <input
                    type="search"
                    x-model="attendanceSearch"
                    placeholder="Search name or Student ID..."
                    aria-label="Search scholars in activity attendance"
                    class="min-h-9 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 sm:w-64"
                >
            </div>
            @error('scheduleAttendance') <flux:error name="scheduleAttendance" class="mt-3" /> @enderror
            <div
                class="admin-table-panel mt-4 max-h-[60vh] overflow-y-auto"
                data-responsive-table="scroll"
                data-table-scroll-y
                role="region"
                aria-label="Activity attendance table"
                tabindex="0"
            >
                <flux:table class="min-w-full text-sm">
                    <flux:table.columns>
                        <flux:table.column>Student ID</flux:table.column>
                        <flux:table.column>Scholar</flux:table.column>
                        <flux:table.column align="center">Attended</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($scheduleAttendanceRecords as $record)
                            @php
                                $searchHaystack = strtolower(($record['student_code'] ?? '').' '.($record['student_name'] ?? ''));
                            @endphp
                            <flux:table.row
                                wire:key="schedule-attendance-{{ $record['user_id'] }}"
                                x-show="attendanceSearch.trim() === '' || {{ Js::from($searchHaystack) }}.includes(attendanceSearch.trim().toLowerCase())"
                            >
                                <flux:table.cell class="font-mono text-xs text-zinc-600 dark:text-zinc-300">{{ $record['student_code'] ?? '—' }}</flux:table.cell>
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
                                        <flux:badge size="sm" color="emerald">Verified</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="zinc">Unverified</flux:badge>
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="4" class="py-0">
                                    <x-attendance-empty-state icon="users" title="No scholars found." />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>
            <div class="mt-5 flex justify-end">
                <flux:button type="button" variant="ghost" x-on:click="attendanceSearch = ''; showScheduleAttendanceModal = false" wire:click="closeScheduleAttendance">Close</flux:button>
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
                <flux:button type="button" variant="danger" wire:click="proceedRevokeScanner" wire:loading.attr="disabled" wire:target="proceedRevokeScanner">Revoke assignment</flux:button>
            </div>
        </div>
    </div>

    <x-review.approve-all-ready-modal
        :show="$showApproveAllReadyModal"
        :count="$approveAllReadyCount"
        entity-label="pending attendance records"
        action-label="Verify"
        confirm-action="approveAllReady"
        cancel-action="cancelApproveAllReady"
    />

    <x-confirm-modal
        :show="$showRejectRecordModal"
        title="Flag Attendance for Follow-up"
        confirm-label="Flag Record"
        confirm-action="proceedRejectRecord"
        cancel-action="cancelRejectRecord"
        variant="danger"
    >
        <div class="space-y-3">
            <p>Provide a reason for flagging this attendance record. The scholar will be notified.</p>
            <x-review.reject-reason-presets
                :presets="\App\Support\ReviewPresets::forWorkflow('attendance')"
                model="rejectReason"
                label="Reason"
                maxlength="500"
                required
            />
        </div>
    </x-confirm-modal>
</div>
