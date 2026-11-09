@php use App\Enums\StudentStatus; @endphp

<div class="admin-page">
    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Student</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">Gratis Hours</span>
    </div>

    <div class="mt-4">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">My Gratis Hours</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTermLabel }}</p>
    </div>

    {{-- Section A & B: Side-by-side cards --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Section A: Summary Card --}}
        <flux:card class="p-6">
            <div class="flex items-center gap-2">
                <flux:icon.clock class="size-5 text-zinc-500 dark:text-zinc-400" />
                <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Total Submitted</span>
                <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($gratisStatus)->badgeColor()" size="sm">{{ StudentStatus::fromOrDefault($gratisStatus)->label() }}</flux:badge>
            </div>

            <div class="mt-6">
                <div class="flex items-baseline justify-between">
                    <span class="text-4xl font-bold text-zinc-900 dark:text-white">{{ $totalGratisHours }}</span>
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">/ {{ $requiredHours }} hrs required</span>
                </div>
                <div class="mt-3 h-3 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div
                        class="h-3 rounded-full {{ StudentStatus::fromOrDefault($gratisStatus)->progressColor() }}"
                        style="width: {{ min(100, (($totalGratisHours ?? 0) / $requiredHours) * 100) }}%"
                    ></div>
                </div>
                <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ $verifiedHours }} hrs verified &middot; {{ max(0, $totalGratisHours - $verifiedHours) }} hrs pending verification
                </p>
            </div>
        </flux:card>

        {{-- Section B: Assigned duty track only --}}
        <flux:card class="p-6">
            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Assigned Duty</h3>
            @if ($assignment)
                @php
                    $dutyBreakdown = match ($assignment->duty_type) {
                        'regular_duty' => $regularDuty,
                        'advance_duty' => $advanceDuty,
                        default => ['hours' => 0, 'verifiedHours' => 0],
                    };
                    $dutyTone = match ($assignment->duty_type) {
                        'regular_duty' => 'bg-blue-500',
                        'advance_duty' => 'bg-amber-500',
                        default => 'bg-zinc-500',
                    };
                @endphp
                <div class="mt-4 flex items-start justify-between gap-3">
                    <div>
                        <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $assignment->duty_type === 'beadle' ? 'Historical duty' : $assignment->label() }}</p>
                        @if ($assignment->duty_type === 'regular_duty')
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $assignment->batch?->label() ?? 'Batch not set' }} · {{ $assignment->batch?->starts_on?->format('M d, Y') ?? '—' }} – {{ $assignment->batch?->ends_on?->format('M d, Y') ?? '—' }}</p>
                        @elseif ($assignment->duty_type === 'advance_duty')
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Paper reference: {{ $assignment->paper_reference }}</p>
                        @elseif ($assignment->duty_type === 'beadle')
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Historical record retained and excluded from current requirements.</p>
                        @endif
                    </div>
                    <span class="shrink-0 text-right text-sm text-zinc-500 dark:text-zinc-400">{{ (int) $dutyBreakdown['hours'] }} hrs · {{ (int) $dutyBreakdown['verifiedHours'] }} verified</span>
                </div>
                <div class="mt-3 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div class="h-2 rounded-full {{ $dutyTone }}" style="width: {{ $requiredHours > 0 ? min(100, ($dutyBreakdown['verifiedHours'] / $requiredHours) * 100) : 0 }}%"></div>
                </div>
            @else
                <x-attendance-empty-state icon="clipboard-document-list" title="Your duty assignment has not been set for this term." />
            @endif
        </flux:card>
    </div>

    {{-- Section C: Entries Table --}}
    <div class="mt-6">
        <section class="admin-card admin-table-panel">
            <div class="admin-card-head">
                <div>
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Gratis Hours Entries</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Only records linked to your assigned duty count toward this term.</p>
                </div>
            </div>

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
                        @forelse ($entries as $entry)
                            <flux:table.row>
                                <flux:table.cell class="font-medium text-zinc-900 dark:text-zinc-100">{{ $entry->created_at->format('M d, Y') }}</flux:table.cell>
                                <flux:table.cell class="text-zinc-600">{{ (int) $entry->hours }}</flux:table.cell>
                                <flux:table.cell class="text-zinc-600">{{ $entry->dutyTypeLabel() }}</flux:table.cell>
                                <flux:table.cell class="text-zinc-600">{{ $entry->description }}</flux:table.cell>
                                <flux:table.cell>
                                    @if ($assignment && (int) $entry->student_duty_assignment_id === (int) $assignment->id && $entry->verified_at)
                                        <flux:badge class="grc-tag" color="emerald" size="sm">Verified</flux:badge>
                                    @elseif ($assignment && (int) $entry->student_duty_assignment_id === (int) $assignment->id)
                                        <flux:badge class="grc-tag" color="amber" size="sm">Pending</flux:badge>
                                    @else
                                        <flux:badge class="grc-tag" color="zinc" size="sm">Historical · not counted</flux:badge>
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
    </div>
</div>
