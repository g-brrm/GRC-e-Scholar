@php
    use App\Enums\StudentStatus;

    $student = auth()->user();
    $gratisState = StudentStatus::fromOrDefault($gratisStatus ?? 'not_started');
    $fellowshipState = StudentStatus::fromOrDefault($fellowshipStatus ?? 'not_started');
    $caregroupState = StudentStatus::fromOrDefault($caregroupStatus ?? 'not_started');
    $devotionState = StudentStatus::fromOrDefault($devotionStatus ?? 'not_started');
    $gradeSlipState = StudentStatus::fromOrDefault($gradeSlipStatus ?? 'not_started');
    $gratisProgress = $gratisRequiredHours > 0 ? min(100, (($totalGratisHours ?? 0) / $gratisRequiredHours) * 100) : 0;
    $fellowshipProgress = $fellowshipRequiredCount > 0 ? min(100, (($fellowshipAttended ?? 0) / $fellowshipRequiredCount) * 100) : 0;
    $caregroupProgress = $caregroupRequiredCount > 0 ? min(100, (($caregroupAttended ?? 0) / $caregroupRequiredCount) * 100) : 0;
@endphp

<div class="dash" data-dashboard-shell="student" wire:poll.visible.60s="refreshDashboard">
    <header class="dash-header">
        <div>
            <flux:heading level="1" size="xl" class="dash-title">Student Dashboard</flux:heading>
            <flux:subheading class="dash-subtitle">Your compliance overview for {{ $currentTermLabel ?: 'the current term' }}.</flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="dash-freshness"><span class="dash-freshness-dot"></span>Updated live</span>
            <flux:button variant="primary" icon="clipboard-document-list" :href="route('student.attendance')" wire:navigate>View attendance</flux:button>
        </div>
    </header>

    <flux:separator variant="subtle" />

    <x-student-qr-panel :qr-svg="$qrSvg" :student="$student" />

    <section data-student-next-actions aria-labelledby="student-next-actions-title" class="space-y-3">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <flux:heading id="student-next-actions-title" level="2" size="lg" class="dash-card-title">Next actions</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Start or review the scholarship tasks that matter for this term.</flux:subheading>
            </div>
            <flux:badge class="grc-tag dash-badge {{ $isEligibleForRenewal ? 'dash-badge-green' : 'dash-badge-amber' }}" size="sm">
                {{ $isEligibleForRenewal ? 'Renewal ready' : 'Review progress' }}
            </flux:badge>
        </header>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <a data-student-action="updating" href="{{ route('student.updating') }}" wire:navigate aria-label="Review Updating" class="group rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] p-4 transition hover:border-[var(--admin-link)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]">
                <div class="flex items-start justify-between gap-3"><flux:icon.clipboard-document-list class="size-5 text-[var(--admin-link)]" /><flux:icon.arrow-up-right class="size-4 text-[var(--admin-text-subtle)] transition group-hover:text-[var(--admin-link)]" /></div>
                <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Updating</p>
                <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Check the active period and submit when it opens.</p>
            </a>

            <a data-student-action="renewal" href="{{ route('student.renewal') }}" wire:navigate aria-label="Review Renewal" class="group rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] p-4 transition hover:border-[var(--admin-link)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]">
                <div class="flex items-start justify-between gap-3"><flux:icon.arrow-path class="size-5 text-[var(--admin-link)]" /><flux:icon.arrow-up-right class="size-4 text-[var(--admin-text-subtle)] transition group-hover:text-[var(--admin-link)]" /></div>
                <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Renewal</p>
                <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">Review eligibility, dates, and any missing requirement.</p>
            </a>

            <a data-student-action="documents" href="{{ route('student.grade-slip') }}" wire:navigate aria-label="Manage grade slip" class="group rounded-lg border border-[var(--admin-border)] bg-[var(--admin-surface)] p-4 transition hover:border-[var(--admin-link)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--admin-link)]">
                <div class="flex items-start justify-between gap-3"><flux:icon.document-text class="size-5 text-[var(--admin-link)]" /><flux:icon.arrow-up-right class="size-4 text-[var(--admin-text-subtle)] transition group-hover:text-[var(--admin-link)]" /></div>
                <p class="mt-3 text-sm font-semibold text-[var(--admin-text)]">Documents</p>
                <p class="mt-1 text-xs leading-5 text-[var(--admin-text-muted)]">View your Grade Slip status and replace rejected files.</p>
            </a>

        </div>

        <p role="status" class="text-xs text-[var(--admin-text-muted)]">
            {{ $isEligibleForRenewal ? 'All current renewal requirements are satisfied.' : 'Status labels and progress totals include verification state, not just submitted activity.' }}
        </p>
    </section>

    <section aria-labelledby="student-voucher-title" @class(['dash-alert dash-alert-success' => $approvedVoucherCode, 'admin-card flex items-start gap-3'])>
        @if ($approvedVoucherCode)
            <flux:icon.ticket class="size-4 shrink-0" />
            <div class="min-w-0 flex-1">
                <p id="student-voucher-title" class="font-semibold">Renewal voucher issued</p>
                <p class="mt-1 text-xs text-[var(--admin-text-muted)]">Keep this code for the scholarship office.</p>
                <code class="mt-2 inline-block rounded-md border border-[var(--admin-border)] bg-[var(--admin-surface)] px-2 py-1 font-mono text-sm font-semibold tracking-wide text-[var(--admin-text)]">{{ $approvedVoucherCode }}</code>
                <div class="mt-2"><a href="{{ route('student.vouchers') }}" wire:navigate class="text-xs font-semibold text-[var(--admin-link)] hover:underline">Open My Vouchers</a></div>
            </div>
            <flux:badge class="grc-tag dash-badge dash-badge-green" size="sm">
                {{ str($approvedVoucherStatus ?: 'issued')->replace('_', ' ')->title() }}
            </flux:badge>
        @else
            <flux:icon.ticket class="mt-0.5 size-4 shrink-0 text-[var(--admin-text-muted)]" />
            <div class="min-w-0 flex-1">
                <p id="student-voucher-title" class="font-semibold text-[var(--admin-text)]">My Renewal Voucher</p>
                <p class="mt-1 text-xs text-[var(--admin-text-muted)]">A unique code will appear here after your renewal application is approved.</p>
            </div>
            <a href="{{ route('student.vouchers') }}" wire:navigate class="shrink-0 text-xs font-semibold text-[var(--admin-link)] hover:underline">My Vouchers</a>
        @endif
    </section>

    <flux:card class="dash-card !p-0">
        <header class="dash-card-head">
            <div>
                <flux:heading level="2" size="lg" class="dash-card-title">Compliance Overview</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Progress toward the requirements for {{ $currentTermLabel ?: 'the current term' }}.</flux:subheading>
            </div>
            <flux:badge class="grc-tag dash-badge dash-badge-maroon" size="sm">{{ $currentTermLabel ?: 'Current term' }}</flux:badge>
        </header>

        <div class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
            <flux:card data-requirement-card="gratis" class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.clock class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Gratis Hours</span></div><flux:badge class="grc-tag" :color="$gratisState->badgeColor()" size="sm">{{ $gratisState->label() }}</flux:badge></div>
                <div class="mt-4 flex items-baseline justify-between gap-3"><span class="text-xl font-bold text-[var(--admin-text)]">{{ $totalGratisHours ?? 0 }}</span><span class="admin-user-meta">/ {{ $gratisRequiredHours }} hrs</span></div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[var(--admin-progress-track)]"><div class="h-full rounded-full {{ $gratisState->progressColor() }}" style="width: {{ $gratisProgress }}%"></div></div>
                <p class="mt-2 text-xs text-[var(--admin-text-muted)]">{{ max(0, $gratisRequiredHours - ($totalGratisHours ?? 0)) }} hours remaining · {{ $gratisRequiredHours }} required hours</p>
            </flux:card>

            <flux:card data-requirement-card="fellowship" class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.user-group class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Fellowship</span></div><flux:badge class="grc-tag" :color="$fellowshipState->badgeColor()" size="sm">{{ $fellowshipState->label() }}</flux:badge></div>
                <div class="mt-4 flex items-baseline justify-between gap-3"><span class="text-xl font-bold text-[var(--admin-text)]">{{ $fellowshipAttended ?? 0 }}/{{ $fellowshipRequiredCount }}</span><span class="admin-user-meta">{{ number_format($fellowshipProgress, 0) }}% of target</span></div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[var(--admin-progress-track)]"><div class="h-full rounded-full {{ $fellowshipState->progressColor() }}" style="width: {{ min(100, $fellowshipProgress) }}%"></div></div>
                <p class="mt-2 text-xs text-[var(--admin-text-muted)]">{{ max(0, $fellowshipRequiredCount - ($fellowshipAttended ?? 0)) }} attendances remaining · {{ $fellowshipRequiredCount }} required attendances</p>
            </flux:card>

            <flux:card data-requirement-card="caregroup" class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.heart class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Caregroup</span></div><flux:badge class="grc-tag" :color="$caregroupState->badgeColor()" size="sm">{{ $caregroupState->label() }}</flux:badge></div>
                <div class="mt-4 flex items-baseline justify-between gap-3"><span class="text-xl font-bold text-[var(--admin-text)]">{{ $caregroupAttended ?? 0 }}/{{ $caregroupRequiredCount }}</span><span class="admin-user-meta">{{ number_format($caregroupProgress, 0) }}% of target</span></div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[var(--admin-progress-track)]"><div class="h-full rounded-full {{ $caregroupState->progressColor() }}" style="width: {{ min(100, $caregroupProgress) }}%"></div></div>
                <p class="mt-2 text-xs text-[var(--admin-text-muted)]">{{ max(0, $caregroupRequiredCount - ($caregroupAttended ?? 0)) }} attendances remaining · {{ $caregroupRequiredCount }} required attendances</p>
            </flux:card>

            <flux:card data-requirement-card="devotion" class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.book-open class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Devotion Notebook</span></div><flux:badge class="grc-tag" :color="$devotionState->badgeColor()" size="sm">{{ $devotionState->label() }}</flux:badge></div>
                <p class="mt-4 text-sm leading-6 text-[var(--admin-text-muted)]">{{ $devotionStatusDescription ?: 'No submission yet.' }}</p>
                <p class="mt-2 text-xs text-[var(--admin-text-muted)]">{{ $devotionRequiredMonths }} required months</p>
            </flux:card>

            <flux:card data-requirement-card="grade" class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.academic-cap class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Grade Slip</span></div><flux:badge class="grc-tag" :color="$gradeSlipState->badgeColor()" size="sm">{{ $gradeSlipState->label() }}</flux:badge></div>
                <p class="mt-4 text-sm leading-6 text-[var(--admin-text-muted)]">{{ $gradeSlipStatusDescription ?: 'No submission yet.' }}</p>
                <p class="mt-2 text-xs text-[var(--admin-text-muted)]">GWA ≤ {{ number_format($maximumGwa, 2) }}</p>
            </flux:card>

            <flux:card class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.calendar-days class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Attendance</span></div><flux:badge class="grc-tag dash-badge dash-badge-green" size="sm">{{ $totalAttendanceDays }} days</flux:badge></div>
                <p class="mt-4 text-sm leading-6 text-[var(--admin-text-muted)]">{{ $todayLog ? 'Attendance recorded today.' : 'No attendance recorded today.' }}</p>
            </flux:card>
        </div>
    </flux:card>

    <div class="dash-mid">
        <flux:card class="dash-card !p-0">
            <header class="dash-card-head">
                <div><flux:heading level="2" size="lg" class="dash-card-title">Upcoming Fellowship Schedules</flux:heading><flux:subheading size="sm" class="admin-user-meta">Your next scheduled fellowship activities.</flux:subheading></div>
                <flux:icon.calendar class="size-4 text-[var(--admin-link)]" />
            </header>
            <div class="space-y-2 p-4">
                @forelse (($upcomingFellowshipSchedules ?? []) as $schedule)
                    <div class="dash-queue-item" wire:key="student-schedule-{{ $schedule->id }}">
                        <div class="min-w-0"><p class="truncate text-sm font-semibold text-[var(--admin-text)]">{{ $schedule->title }}</p><p class="admin-user-meta">{{ \Carbon\Carbon::parse($schedule->scheduled_date)->format('M d, Y') }} @if ($schedule->start_time) · {{ \Carbon\Carbon::parse($schedule->start_time)->format('g:i A') }} @endif @if ($schedule->location) · {{ $schedule->location }} @endif</p></div>
                        <flux:icon.chevron-right class="size-4 shrink-0 text-[var(--admin-text-subtle)]" />
                    </div>
                @empty
                    <x-attendance-empty-state icon="calendar" title="No upcoming fellowship schedules." />
                @endforelse
            </div>
        </flux:card>

        <flux:card class="dash-card dash-pad !p-0">
            <div class="dash-card-head dash-card-head-compact !px-4 !pt-4" data-attendance-snapshot>
                <div class="min-w-0">
                    <flux:heading level="2" size="lg" class="dash-card-title">Attendance Snapshot</flux:heading>
                    <flux:subheading size="sm" class="admin-user-meta">Your most recent attendance status.</flux:subheading>
                </div>
                <flux:icon.clock class="size-4 shrink-0 text-[var(--admin-link)]" />
            </div>
            <div class="px-4 pb-4 pt-3">
                <div class="dash-queue-item"><span class="admin-user-meta">Today</span><flux:badge class="grc-tag dash-badge {{ $todayLog ? 'dash-badge-green' : 'dash-badge-amber' }}" size="sm">{{ $todayLog ? 'Recorded' : 'Not recorded' }}</flux:badge></div>
                <div class="dash-queue-item"><span class="admin-user-meta">Latest record</span><span class="text-right text-xs font-semibold text-[var(--admin-text)]">{{ $latestLog?->log_date ?? 'No record yet' }}</span></div>
                <div class="dash-queue-item"><span class="admin-user-meta">Total attendance days</span><span class="text-xs font-semibold text-[var(--admin-text)]">{{ $totalAttendanceDays }}</span></div>
            </div>
        </flux:card>
    </div>

    <flux:card class="dash-card !p-0">
        <header class="dash-card-head">
            <div>
                <flux:heading level="2" size="lg" class="dash-card-title">Upcoming Duty Schedules</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Planned shifts only; verified Gratis scans determine completed hours.</flux:subheading>
            </div>
            <flux:icon.calendar-days class="size-4 text-[var(--admin-link)]" />
        </header>
        <div class="space-y-2 p-4">
            @forelse (($upcomingDutySchedules ?? []) as $dutySchedule)
                <div class="dash-queue-item" wire:key="student-duty-schedule-{{ $dutySchedule->id }}">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-[var(--admin-text)]">{{ $dutySchedule->notes ?: 'Scholarship duty shift' }}</p>
                        <p class="admin-user-meta">
                            {{ $dutySchedule->starts_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A') }} – {{ $dutySchedule->ends_at?->setTimezone('Asia/Manila')->format('h:i A') }}
                            · {{ $dutySchedule->department?->name ?? 'Department not set' }}
                            · {{ $dutySchedule->employee?->name ?? 'Employee not assigned' }}
                        </p>
                    </div>
                    <flux:badge class="grc-tag" color="blue" size="sm">Scheduled</flux:badge>
                </div>
            @empty
                <x-attendance-empty-state icon="calendar-days" title="No upcoming duty schedules." />
            @endforelse
        </div>
    </flux:card>

    <flux:card class="dash-card !p-0">
        <header class="dash-card-head">
            <div>
                <flux:heading level="2" size="lg" class="dash-card-title">My Duty Assignment</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Only your assigned duty type is counted for this term.</flux:subheading>
            </div>
            <flux:icon.clipboard-document-check class="size-4 text-[var(--admin-link)]" />
        </header>
        <div class="p-4">
            @if ($currentDutyAssignment)
                @php
                    $assignedDutyBreakdown = match ($currentDutyAssignment->duty_type) {
                        'regular_duty' => 'Regular Duty',
                        'advance_duty' => 'Advance Duty',
                        'beadle' => 'Beadle Credits',
                        default => 'Duty assignment',
                    };
                @endphp
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-[var(--admin-text)]">{{ $assignedDutyBreakdown }}</p>
                        @if ($currentDutyAssignment->duty_type === 'regular_duty')
                            <p class="admin-user-meta mt-1">{{ $currentDutyAssignment->batch?->label() ?? 'Batch not set' }} · {{ $currentDutyAssignment->batch?->starts_on?->format('M d, Y') ?? '—' }} – {{ $currentDutyAssignment->batch?->ends_on?->format('M d, Y') ?? '—' }}</p>
                        @elseif ($currentDutyAssignment->duty_type === 'advance_duty')
                            <p class="admin-user-meta mt-1">Department paper reference: {{ $currentDutyAssignment->paper_reference }}</p>
                        @else
                            <p class="admin-user-meta mt-1">Beadle assignment for {{ $currentTermLabel ?: 'the current term' }}.</p>
                        @endif
                    </div>
                    <flux:button variant="outline" size="sm" icon="arrow-up-right" :href="route('student.gratis-hours')" wire:navigate>View duty records</flux:button>
                </div>
            @else
                <x-attendance-empty-state icon="clipboard-document-list" title="Your duty assignment has not been set for this term." />
            @endif
        </div>
    </flux:card>

    <section aria-labelledby="student-gratis-entries-title" class="admin-card admin-table-panel">
        <header class="admin-card-head flex flex-wrap items-start justify-between gap-3">
            <div>
                <flux:heading id="student-gratis-entries-title" level="2" size="lg" class="dash-card-title">Gratis Hours Entries</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Recent records for your assigned duty type.</flux:subheading>
            </div>
            <flux:button variant="ghost" size="sm" icon="arrow-right" :href="route('student.gratis-hours')" wire:navigate>All records</flux:button>
        </header>
        <div class="overflow-x-auto scrollbar-hide" data-responsive-table="scroll">
            <flux:table class="min-w-[680px] text-sm">
                <flux:table.columns>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Hours</flux:table.column>
                    <flux:table.column>Duty Type</flux:table.column>
                    <flux:table.column>Description</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($recentGratisHourEntries as $entry)
                        <flux:table.row wire:key="dashboard-gratis-entry-{{ $entry->id }}">
                            <flux:table.cell class="font-medium text-[var(--admin-text)]">{{ $entry->created_at?->format('M d, Y') ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ (int) $entry->hours }}</flux:table.cell>
                            <flux:table.cell>{{ $entry->dutyTypeLabel() }}</flux:table.cell>
                            <flux:table.cell class="max-w-64 truncate">{{ $entry->description ?: '—' }}</flux:table.cell>
                            <flux:table.cell>
                                @if ($entry->verified_at)
                                    <flux:badge color="emerald" size="sm">Verified</flux:badge>
                                @else
                                    <flux:badge color="amber" size="sm">Pending</flux:badge>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-0">
                                <x-attendance-empty-state icon="clock" title="No gratis hours entries yet." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </section>

    <div x-cloak x-show="$wire.isEligibleForRenewal" class="dash-alert dash-alert-success">
        <flux:icon.sparkles class="size-4 shrink-0" />
        <div class="min-w-0 flex-1"><p class="font-semibold">You are eligible for renewal.</p><p class="mt-0.5 text-xs">All requirements are satisfied. You may now submit your renewal application.</p></div>
        <flux:button variant="primary" size="sm" icon="arrow-right" :href="route('student.renewal')" wire:navigate>Proceed</flux:button>
    </div>
</div>
