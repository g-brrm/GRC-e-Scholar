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
    <header class="dash-header hidden lg:flex">
        <div>
            <flux:heading level="1" size="xl" class="dash-title">Student Dashboard</flux:heading>
            <flux:subheading class="dash-subtitle">Your compliance overview for {{ $currentTermLabel ?: 'the current term' }}.</flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="dash-freshness"><span class="dash-freshness-dot"></span>Updated live</span>
            <flux:button variant="primary" icon="clipboard-document-list" :href="route('student.attendance')" wire:navigate>View attendance</flux:button>
        </div>
    </header>

    <flux:separator variant="subtle" class="hidden lg:block" />

    @php
        $overallCompliancePct = (int) round(($gratisProgress + min(100, $fellowshipProgress) + min(100, $caregroupProgress)) / 3);
    @endphp
    <div class="space-y-4 lg:hidden" data-mobile-student-hero>
        <div class="space-y-2.5 rounded-2xl p-4 text-white" style="background: linear-gradient(135deg, #AB0A0A 0%, #7f0707 100%);">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-red-100">Scholarship Status</span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" style="background-color: rgba(255, 255, 255, 0.2);">{{ $isEligibleForRenewal ? 'Renewal Ready' : 'Active' }}</span>
            </div>
            <div class="text-lg font-bold leading-snug">{{ $student?->name ?: 'Scholar' }}</div>
            <div class="h-2 w-full overflow-hidden rounded-full" style="background-color: rgba(0, 0, 0, 0.28);">
                <div class="h-full rounded-full" style="background-color: #ffffff; width: {{ max(0, min(100, $overallCompliancePct)) }}%"></div>
            </div>
            <div class="flex items-center justify-between text-xs text-red-100">
                <span>Overall Progress: {{ $overallCompliancePct }}%</span>
                <span>{{ $totalGratisHours ?? 0 }} / {{ $gratisRequiredHours }} Duty hrs</span>
            </div>
        </div>

        @if ($approvedVoucherCode)
            <a href="{{ route('student.vouchers') }}" wire:navigate class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-left transition active:scale-[0.99]">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                        <flux:icon.ticket class="size-4 shrink-0" />
                        <span>Renewal Voucher Ready</span>
                    </div>
                    <div class="mt-0.5 truncate font-mono text-xs font-semibold text-emerald-800 dark:text-emerald-200">{{ $approvedVoucherCode }}</div>
                </div>
                <span class="shrink-0 text-xs font-semibold text-emerald-700 dark:text-emerald-300">View &rsaquo;</span>
            </a>
        @endif

        <div class="grid grid-cols-2 gap-3">
            <a href="{{ route('student.attendance-qr') }}" wire:navigate class="rounded-2xl border border-zinc-200 bg-white p-3.5 text-left transition active:scale-[0.98] dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Quick Action</div>
                <div class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Show My QR</div>
                <div class="mt-1 text-xs text-emerald-500">Ready to scan</div>
            </a>
            <a href="{{ route('student.applications') }}" wire:navigate class="rounded-2xl border border-zinc-200 bg-white p-3.5 text-left transition active:scale-[0.98] dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Applications</div>
                <div class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Updating &amp; Renewal</div>
                <div class="mt-1 text-xs text-amber-500">{{ $currentTermLabel ?: 'Current term' }}</div>
            </a>
        </div>
    </div>

    <x-student-qr-panel :qr-svg="$qrSvg" :student="$student" />

    {{-- Mobile Decluttered Home Summary (replaces 15+ duplicate desktop boxes on phones) --}}
    <div class="space-y-4 lg:hidden" data-mobile-student-summary>
        {{-- 1. My Requirements (1 unified card, 5 tappable rows -> My Compliance tabs) --}}
        @php
            $dotColor = static fn (string $status): string => match ($status) {
                'complete', 'approved', 'verified' => 'bg-emerald-500',
                'in_progress', 'pending' => 'bg-amber-500',
                'rejected' => 'bg-red-500',
                default => 'bg-zinc-400 dark:bg-zinc-600',
            };
        @endphp
        <section class="admin-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">My Requirements</h2>
                <a href="{{ route('student.compliance') }}" wire:navigate class="-my-3 -mr-2 inline-flex min-h-11 min-w-11 items-center justify-end px-2 text-xs font-semibold text-red-600 dark:text-red-400">See all &rsaquo;</a>
            </div>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                <a href="{{ route('student.compliance', ['tab' => 'gratis']) }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                    <div class="flex items-center gap-2.5">
                        <span class="size-2 shrink-0 rounded-full {{ $dotColor($gratisStatus ?? 'not_started') }}"></span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100">Gratis Hours</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                        <span>{{ $totalGratisHours ?? 0 }} / {{ $gratisRequiredHours }} hrs</span>
                        <flux:icon.chevron-right class="size-4 text-zinc-400" />
                    </div>
                </a>
                <a href="{{ route('student.compliance', ['tab' => 'fellowships']) }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                    <div class="flex items-center gap-2.5">
                        <span class="size-2 shrink-0 rounded-full {{ $dotColor($fellowshipStatus ?? 'not_started') }}"></span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100">Fellowship</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                        <span>{{ $fellowshipAttended ?? 0 }} / {{ $fellowshipRequiredCount }}</span>
                        <flux:icon.chevron-right class="size-4 text-zinc-400" />
                    </div>
                </a>
                <a href="{{ route('student.compliance', ['tab' => 'caregroup']) }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                    <div class="flex items-center gap-2.5">
                        <span class="size-2 shrink-0 rounded-full {{ $dotColor($caregroupStatus ?? 'not_started') }}"></span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100">Caregroup</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                        <span>{{ $caregroupAttended ?? 0 }} / {{ $caregroupRequiredCount }}</span>
                        <flux:icon.chevron-right class="size-4 text-zinc-400" />
                    </div>
                </a>
                <a href="{{ route('student.compliance', ['tab' => 'devotion']) }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                    <div class="flex items-center gap-2.5">
                        <span class="size-2 shrink-0 rounded-full {{ $dotColor($devotionStatus ?? 'not_started') }}"></span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100">Devotion Notebook</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                        <span>{{ $devotionState->label() }}</span>
                        <flux:icon.chevron-right class="size-4 text-zinc-400" />
                    </div>
                </a>
                <a href="{{ route('student.compliance', ['tab' => 'grades']) }}" wire:navigate class="mobile-list-row flex items-center justify-between gap-3 px-4 py-3 text-sm">
                    <div class="flex items-center gap-2.5">
                        <span class="size-2 shrink-0 rounded-full {{ $dotColor($gradeSlipStatus ?? 'not_started') }}"></span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100">Grade Slip</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                        <span>{{ $gradeSlipState->label() }}</span>
                        <flux:icon.chevron-right class="size-4 text-zinc-400" />
                    </div>
                </a>
            </div>
        </section>

        {{-- 2. Today & Upcoming (1 unified card replacing 4 empty boxes) --}}
        @php
            $upcomingFellowships = collect($upcomingFellowshipSchedules ?? []);
            $upcomingDuties = collect($upcomingDutySchedules ?? []);
        @endphp
        <section class="admin-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Today &amp; Upcoming</h2>
                <a href="{{ route('student.attendance-qr') }}" wire:navigate class="-my-3 -mr-2 inline-flex min-h-11 min-w-11 items-center justify-end px-2 text-xs font-semibold text-red-600 dark:text-red-400">Logs &rsaquo;</a>
            </div>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Today's Attendance</p>
                        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                            Latest: {{ $latestLog?->log_date ? \Carbon\Carbon::parse($latestLog->log_date)->format('M d, Y') : 'No record yet' }} &middot; {{ $totalAttendanceDays }} {{ $totalAttendanceDays === 1 ? 'day' : 'days' }} total
                        </p>
                    </div>
                    <flux:badge class="grc-tag shrink-0" :color="$todayLog ? 'emerald' : 'amber'" size="sm">
                        {{ $todayLog ? 'Recorded' : 'Not recorded' }}
                    </flux:badge>
                </div>

                @foreach ($upcomingFellowships->take(2) as $schedule)
                    <div class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $schedule->title }}</p>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                Fellowship &middot; {{ \Carbon\Carbon::parse($schedule->scheduled_date)->format('M d, Y') }}
                                @if ($schedule->start_time) &middot; {{ \Carbon\Carbon::parse($schedule->start_time)->format('g:i A') }} @endif
                            </p>
                        </div>
                        <flux:badge class="grc-tag shrink-0" color="zinc" size="sm">Upcoming</flux:badge>
                    </div>
                @endforeach

                @foreach ($upcomingDuties->take(2) as $dutySchedule)
                    <div class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $dutySchedule->notes ?: 'Scholarship duty shift' }}</p>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                Duty &middot; {{ $dutySchedule->starts_at?->setTimezone('Asia/Manila')->format('M d, h:i A') }}
                            </p>
                        </div>
                        <flux:badge class="grc-tag shrink-0" color="blue" size="sm">Scheduled</flux:badge>
                    </div>
                @endforeach

                @if ($upcomingFellowships->isEmpty() && $upcomingDuties->isEmpty())
                    <p class="px-4 py-3 text-xs text-zinc-500 dark:text-zinc-400">
                        No upcoming fellowship or duty schedules right now.
                    </p>
                @endif
            </div>
        </section>
    </div>

    <div class="hidden space-y-6 lg:block">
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

    <section aria-labelledby="student-voucher-title" @class(['dash-alert dash-alert-success' => $approvedVoucherCode, 'admin-card admin-card-pad flex items-start gap-3 p-4' => ! $approvedVoucherCode])>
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
                        default => 'Historical duty',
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
                            <p class="admin-user-meta mt-1">Historical duty assignment retained for this term.</p>
                        @endif
                    </div>
                    <flux:button variant="outline" size="sm" icon="arrow-up-right" :href="route('student.gratis-hours')" wire:navigate>View duty records</flux:button>
                </div>
            @else
                <x-attendance-empty-state icon="clipboard-document-list" title="Your duty assignment has not been set for this term." />
            @endif
        </div>
    </flux:card>

    <section aria-labelledby="student-gratis-entries-title" class="admin-card admin-table-panel overflow-hidden">
        <header class="admin-card-head flex flex-wrap items-start justify-between gap-3">
            <div>
                <flux:heading id="student-gratis-entries-title" level="2" size="lg" class="dash-card-title">Gratis Hours Entries</flux:heading>
                <flux:subheading size="sm" class="admin-user-meta">Recent records for your assigned duty type.</flux:subheading>
            </div>
        </header>

        <div class="overflow-x-auto" data-responsive-table="scroll">
            @if (count($recentGratisHourEntries) === 0)
                <div class="p-4">
                    <x-attendance-empty-state icon="clock" title="No gratis hours entries yet." />
                </div>
            @else
                <flux:table class="w-full text-sm">
                    <flux:table.columns>
                        <flux:table.column class="whitespace-nowrap">Date</flux:table.column>
                        <flux:table.column class="whitespace-nowrap">Hours</flux:table.column>
                        <flux:table.column class="hidden whitespace-nowrap md:table-cell">Duty Type</flux:table.column>
                        <flux:table.column class="hidden whitespace-nowrap md:table-cell">Description</flux:table.column>
                        <flux:table.column class="whitespace-nowrap text-right md:text-left">Status</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($recentGratisHourEntries as $entry)
                            <flux:table.row wire:key="dashboard-gratis-entry-{{ $entry->id }}">
                                <flux:table.cell class="whitespace-nowrap font-medium text-[var(--admin-text)]">
                                    <div>{{ $entry->created_at?->format('M d, Y') ?? '—' }}</div>
                                    <div class="text-[11px] font-normal text-zinc-500 dark:text-zinc-400 md:hidden">{{ $entry->dutyTypeLabel() }}</div>
                                </flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap text-zinc-600 dark:text-zinc-300">
                                    <div>{{ (int) $entry->hours }} {{ (int) $entry->hours === 1 ? 'hr' : 'hrs' }}</div>
                                    @if ($entry->description)
                                        <div class="max-w-32 truncate text-[11px] text-zinc-500 dark:text-zinc-400 md:hidden">{{ $entry->description }}</div>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="hidden whitespace-nowrap text-zinc-600 dark:text-zinc-300 md:table-cell">{{ $entry->dutyTypeLabel() }}</flux:table.cell>
                                <flux:table.cell class="hidden max-w-56 truncate text-zinc-600 dark:text-zinc-300 md:table-cell">{{ $entry->description ?: '—' }}</flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap text-right md:text-left">
                                    @if ($entry->verified_at)
                                        <flux:badge color="emerald" size="sm">Verified</flux:badge>
                                    @else
                                        <flux:badge color="amber" size="sm">Pending</flux:badge>
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @endif
        </div>
    </section>
    </div>

    <div x-cloak x-show="$wire.isEligibleForRenewal" class="dash-alert dash-alert-success">
        <flux:icon.sparkles class="size-4 shrink-0" />
        <div class="min-w-0 flex-1"><p class="font-semibold">You are eligible for renewal.</p><p class="mt-0.5 text-xs">All requirements are satisfied. You may now submit your renewal application.</p></div>
        <flux:button variant="primary" size="sm" icon="arrow-right" :href="route('student.renewal')" wire:navigate>Proceed</flux:button>
    </div>
</div>
