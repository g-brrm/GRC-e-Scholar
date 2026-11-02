@php
    use App\Enums\StudentStatus;

    $gratisState = StudentStatus::fromOrDefault($gratisStatus ?? 'not_started');
    $fellowshipState = StudentStatus::fromOrDefault($fellowshipStatus ?? 'not_started');
    $caregroupState = StudentStatus::fromOrDefault($caregroupStatus ?? 'not_started');
    $devotionState = StudentStatus::fromOrDefault($devotionStatus ?? 'not_started');
    $gradeSlipState = StudentStatus::fromOrDefault($gradeSlipStatus ?? 'not_started');
    $gratisProgress = $gratisRequiredHours > 0 ? min(100, (($totalGratisHours ?? 0) / $gratisRequiredHours) * 100) : 0;
    $fellowshipProgress = ($totalFellowshipEvents ?? 0) > 0 ? (($fellowshipAttended ?? 0) / $totalFellowshipEvents) * 100 : 0;
    $caregroupProgress = ($totalCaregroupMeetings ?? 0) > 0 ? (($caregroupAttended ?? 0) / $totalCaregroupMeetings) * 100 : 0;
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

    <flux:card class="dash-card !p-0">
        <header class="dash-card-head">
            <div>
                <flux:heading level="2" size="lg" class="dash-card-title">Compliance Overview</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Progress toward the requirements for {{ $currentTermLabel ?: 'the current term' }}.</flux:subheading>
            </div>
            <flux:badge class="grc-tag dash-badge dash-badge-maroon" size="sm">{{ $currentTermLabel ?: 'Current term' }}</flux:badge>
        </header>

        <div class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
            <flux:card class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.clock class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Gratis Hours</span></div><flux:badge class="grc-tag" :color="$gratisState->badgeColor()" size="sm">{{ $gratisState->label() }}</flux:badge></div>
                <div class="mt-4 flex items-baseline justify-between gap-3"><span class="text-xl font-bold text-[var(--admin-text)]">{{ $totalGratisHours ?? 0 }}</span><span class="admin-user-meta">/ {{ $gratisRequiredHours }} hrs</span></div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[var(--admin-progress-track)]"><div class="h-full rounded-full {{ $gratisState->progressColor() }}" style="width: {{ $gratisProgress }}%"></div></div>
            </flux:card>

            <flux:card class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.user-group class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Fellowship</span></div><flux:badge class="grc-tag" :color="$fellowshipState->badgeColor()" size="sm">{{ $fellowshipState->label() }}</flux:badge></div>
                <div class="mt-4 flex items-baseline justify-between gap-3"><span class="text-xl font-bold text-[var(--admin-text)]">{{ $fellowshipAttended ?? 0 }}/{{ $totalFellowshipEvents ?? 0 }}</span><span class="admin-user-meta">{{ number_format($fellowshipProgress, 0) }}% attended</span></div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[var(--admin-progress-track)]"><div class="h-full rounded-full {{ $fellowshipState->progressColor() }}" style="width: {{ min(100, $fellowshipProgress) }}%"></div></div>
            </flux:card>

            <flux:card class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.heart class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Caregroup</span></div><flux:badge class="grc-tag" :color="$caregroupState->badgeColor()" size="sm">{{ $caregroupState->label() }}</flux:badge></div>
                <div class="mt-4 flex items-baseline justify-between gap-3"><span class="text-xl font-bold text-[var(--admin-text)]">{{ $caregroupAttended ?? 0 }}/{{ $totalCaregroupMeetings ?? 0 }}</span><span class="admin-user-meta">{{ number_format($caregroupProgress, 0) }}% attended</span></div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[var(--admin-progress-track)]"><div class="h-full rounded-full {{ $caregroupState->progressColor() }}" style="width: {{ min(100, $caregroupProgress) }}%"></div></div>
            </flux:card>

            <flux:card class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.book-open class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Devotion Notebook</span></div><flux:badge class="grc-tag" :color="$devotionState->badgeColor()" size="sm">{{ $devotionState->label() }}</flux:badge></div>
                <p class="mt-4 text-sm leading-6 text-[var(--admin-text-muted)]">{{ $devotionStatusDescription ?: 'No submission yet.' }}</p>
            </flux:card>

            <flux:card class="rounded-lg !p-4">
                <div class="flex items-start justify-between gap-3"><div class="flex items-center gap-2"><flux:icon.academic-cap class="size-4 text-[var(--admin-link)]" /><span class="text-sm font-semibold text-[var(--admin-text)]">Grade Slip</span></div><flux:badge class="grc-tag" :color="$gradeSlipState->badgeColor()" size="sm">{{ $gradeSlipState->label() }}</flux:badge></div>
                <p class="mt-4 text-sm leading-6 text-[var(--admin-text-muted)]">{{ $gradeSlipStatusDescription ?: 'No submission yet.' }}</p>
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
            <div class="dash-card-head dash-card-head-compact"><div><flux:heading level="2" size="lg" class="dash-card-title">Attendance Snapshot</flux:heading><flux:subheading size="sm" class="admin-user-meta">Your most recent attendance status.</flux:subheading></div><flux:icon.clock class="size-4 text-[var(--admin-link)]" /></div>
            <div class="mt-4 space-y-2">
                <div class="dash-queue-item"><span class="admin-user-meta">Today</span><flux:badge class="grc-tag dash-badge {{ $todayLog ? 'dash-badge-green' : 'dash-badge-amber' }}" size="sm">{{ $todayLog ? 'Recorded' : 'Not recorded' }}</flux:badge></div>
                <div class="dash-queue-item"><span class="admin-user-meta">Latest record</span><span class="text-right text-xs font-semibold text-[var(--admin-text)]">{{ $latestLog?->log_date ?? 'No record yet' }}</span></div>
                <div class="dash-queue-item"><span class="admin-user-meta">Total attendance days</span><span class="text-xs font-semibold text-[var(--admin-text)]">{{ $totalAttendanceDays }}</span></div>
            </div>
        </flux:card>
    </div>

    <div x-cloak x-show="$wire.isEligibleForRenewal" class="dash-alert dash-alert-success">
        <flux:icon.sparkles class="size-4 shrink-0" />
        <div class="min-w-0 flex-1"><p class="font-semibold">You are eligible for renewal.</p><p class="mt-0.5 text-xs">All requirements are satisfied. You may now submit your renewal application.</p></div>
        <flux:button variant="primary" size="sm" icon="arrow-right" :href="route('student.renewal')" wire:navigate>Proceed</flux:button>
    </div>
</div>
