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

        {{-- Section B: Breakdown Card --}}
        <flux:card class="p-6">
            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Duty Type Breakdown</h3>

            {{-- Regular Duty --}}
            <div class="mt-4">
                <div class="flex items-center justify-between text-sm">
                    <span class="font-medium text-zinc-900 dark:text-zinc-100">Regular Duty</span>
                    <span class="text-zinc-500 dark:text-zinc-400">{{ (int) $regularDuty['hours'] }} hrs ({{ (int) $regularDuty['verifiedHours'] }} verified)</span>
                </div>
                <div class="mt-1 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div
                        class="h-2 rounded-full bg-blue-500"
                        style="width: {{ $totalGratisHours > 0 ? min(100, ($regularDuty['hours'] / $totalGratisHours) * 100) : 0 }}%"
                    ></div>
                </div>
            </div>

            {{-- Advance Duty --}}
            <div class="mt-3">
                <div class="flex items-center justify-between text-sm">
                    <span class="font-medium text-zinc-900 dark:text-zinc-100">Advance Duty</span>
                    <span class="text-zinc-500 dark:text-zinc-400">{{ (int) $advanceDuty['hours'] }} hrs ({{ (int) $advanceDuty['verifiedHours'] }} verified)</span>
                </div>
                <div class="mt-1 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div
                        class="h-2 rounded-full bg-amber-500"
                        style="width: {{ $totalGratisHours > 0 ? min(100, ($advanceDuty['hours'] / $totalGratisHours) * 100) : 0 }}%"
                    ></div>
                </div>
            </div>

            {{-- Beadle Credits --}}
            <div class="mt-3">
                <div class="flex items-center justify-between text-sm">
                    <span class="font-medium text-zinc-900 dark:text-zinc-100">Beadle Credits</span>
                    <span class="text-zinc-500 dark:text-zinc-400">{{ (int) $beadleCredits['hours'] }} hrs ({{ (int) $beadleCredits['verifiedHours'] }} verified)</span>
                </div>
                <div class="mt-1 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div
                        class="h-2 rounded-full bg-indigo-500"
                        style="width: {{ $totalGratisHours > 0 ? min(100, ($beadleCredits['hours'] / $totalGratisHours) * 100) : 0 }}%"
                    ></div>
                </div>
            </div>
        </flux:card>
    </div>

    {{-- Section C: Entries Table --}}
    <div class="mt-6">
        <flux:card class="p-6">
            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Gratis Hours Entries</h3>

            <div class="mt-4 overflow-x-auto" data-responsive-table="scroll">
                <flux:table class="min-w-full text-sm">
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
                                    @if ($entry->verified_at)
                                        <flux:badge class="grc-tag" color="emerald" size="sm">Verified</flux:badge>
                                    @else
                                        <flux:badge class="grc-tag" color="amber" size="sm">Pending</flux:badge>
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
        </flux:card>
    </div>
</div>
