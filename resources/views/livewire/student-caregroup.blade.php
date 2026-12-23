@php use App\Enums\StudentStatus; @endphp

<div class="admin-page">
    @if (! $embedded)
        {{-- Breadcrumb --}}
        <div class="hidden items-center gap-2 text-sm text-zinc-400 lg:flex">
            <span>Student</span>
            <flux:icon.chevron-right class="size-4" />
            <span class="text-zinc-900 dark:text-zinc-100">Caregroup Attendance</span>
        </div>

        <div class="lg:mt-4">
            <h2 class="text-xl font-bold tracking-tight text-zinc-900 dark:text-white lg:text-2xl">Caregroup Attendance</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTermLabel }}</p>
        </div>

        {{-- Section A: Status Summary Card --}}
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <flux:card class="p-6">
                <div class="flex items-center gap-2">
                    <flux:icon.heart class="size-5 text-zinc-500 dark:text-zinc-400" />
                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Caregroup Attendance</span>
                    <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($caregroupStatus)->badgeColor()" size="sm">{{ StudentStatus::fromOrDefault($caregroupStatus)->label() }}</flux:badge>
                </div>

                <div class="mt-6">
                    <div class="flex items-baseline justify-between">
                        <span class="text-4xl font-bold text-zinc-900 dark:text-white">{{ $attended }}</span>
                        <span class="text-sm text-zinc-500 dark:text-zinc-400">/ 8 required</span>
                    </div>
                    <div class="mt-3 h-3 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                        <div
                            class="h-3 rounded-full {{ StudentStatus::fromOrDefault($caregroupStatus)->progressColor() }}"
                            style="width: {{ min(100, (($attended ?? 0) / 8) * 100) }}%"
                        ></div>
                    </div>
                    <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                        @php
                            $verifiedCount = $attendanceRecords instanceof \Illuminate\Support\Collection || is_array($attendanceRecords)
                                ? collect($attendanceRecords)->where('attended', true)->whereNotNull('verified_at')->count()
                                : 0;
                            $unverifiedCount = $attendanceRecords instanceof \Illuminate\Support\Collection || is_array($attendanceRecords)
                                ? collect($attendanceRecords)->where('attended', true)->whereNull('verified_at')->count()
                                : 0;
                        @endphp
                        {{ $verifiedCount }} verified &middot; {{ $unverifiedCount }} pending verification
                    </p>
                </div>
            </flux:card>
        </div>
    @else
        <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Caregroup Attendance History</h3>
    @endif

    {{-- Section B: Attendance History Table --}}
    <section @class(['admin-card admin-table-panel overflow-hidden', 'mt-6' => ! $embedded, 'mt-3' => $embedded])>
        <div class="overflow-x-auto" data-responsive-table="scroll">
            @if (count($attendanceRecords) === 0)
                <div class="p-4">
                    <x-attendance-empty-state icon="user-group" title="No caregroup attendance records yet." />
                </div>
            @else
                <flux:table class="w-full text-sm">
                    <flux:table.columns>
                        <flux:table.column class="whitespace-nowrap">Date</flux:table.column>
                        <flux:table.column class="whitespace-nowrap">Attended</flux:table.column>
                        <flux:table.column class="whitespace-nowrap text-right md:text-left"><span class="hidden sm:inline">Verification </span>Status</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($attendanceRecords as $record)
                            <flux:table.row wire:key="caregroup-record-row-{{ $record->id }}">
                                <flux:table.cell class="whitespace-nowrap font-medium text-zinc-900 dark:text-zinc-100">{{ $record->meeting_date?->format('M d, Y') ?? '-' }}</flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap">
                                    @if ($record->attended)
                                        <svg class="h-5 w-5 text-emerald-500" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                        </svg>
                                    @else
                                        <svg class="h-5 w-5 text-rose-500" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                        </svg>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap text-right md:text-left">
                                    @if ($record->attended)
                                        @if ($record->verified_at)
                                            <flux:badge class="grc-tag" color="emerald" size="sm">Verified</flux:badge>
                                        @else
                                            <flux:badge class="grc-tag" color="amber" size="sm">Unverified</flux:badge>
                                        @endif
                                    @else
                                        <flux:badge class="grc-tag" color="zinc" size="sm">Not Attended</flux:badge>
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
