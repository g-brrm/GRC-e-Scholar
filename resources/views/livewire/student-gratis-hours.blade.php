@php use App\Enums\StudentStatus; @endphp

<div class="admin-page">
    @if (! $embedded)
        {{-- Breadcrumb --}}
        <div class="hidden items-center gap-2 text-sm text-zinc-400 lg:flex">
            <span>Student</span>
            <flux:icon.chevron-right class="size-4" />
            <span class="text-zinc-900 dark:text-zinc-100">Gratis Hours</span>
        </div>

        <div class="lg:mt-4">
            <h2 class="text-xl font-bold tracking-tight text-zinc-900 dark:text-white lg:text-2xl">My Gratis Hours</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTermLabel }}</p>
        </div>
    @endif

    {{-- Section A & B: Side-by-side cards --}}
    <div @class(['grid grid-cols-1 gap-4', 'mt-6 lg:grid-cols-2' => ! $embedded])>
        @if (! $embedded)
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
        @endif

        {{-- Section B: Assigned duty track only --}}
        <flux:card @class(['p-6' => ! $embedded, 'p-4' => $embedded])>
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
    <div @class(['mt-6' => ! $embedded, 'mt-3' => $embedded])>
        <section class="admin-card admin-table-panel overflow-hidden">
            <div class="admin-card-head">
                <div>
                    <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Gratis Hours Entries</h3>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Only records linked to your assigned duty count toward this term.</p>
                </div>
            </div>

            <div class="overflow-x-auto" data-responsive-table="scroll">
                @if (count($entries) === 0)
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
                            @foreach ($entries as $entry)
                                <flux:table.row wire:key="gratis-entry-row-{{ $entry->id }}">
                                    <flux:table.cell class="whitespace-nowrap font-medium text-zinc-900 dark:text-zinc-100">
                                        <div>{{ $entry->created_at->format('M d, Y') }}</div>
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
                                        @if ($assignment && (int) $entry->student_duty_assignment_id === (int) $assignment->id && $entry->verified_at)
                                            <flux:badge class="grc-tag" color="emerald" size="sm">Verified</flux:badge>
                                        @elseif ($assignment && (int) $entry->student_duty_assignment_id === (int) $assignment->id)
                                            <flux:badge class="grc-tag" color="amber" size="sm">Pending</flux:badge>
                                        @else
                                            <flux:badge class="grc-tag" color="zinc" size="sm">Historical</flux:badge>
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
</div>
