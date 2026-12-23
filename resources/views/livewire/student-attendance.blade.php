@php
    $resolveStatusTone = static function (?string $status, $timeIn, $timeOut): string {
        $normalized = \Illuminate\Support\Str::of((string) ($status ?? ''))->lower()->toString();

        if ($normalized === '') {
            return $timeOut !== null ? 'grc-status-active' : ($timeIn !== null ? 'grc-status-neutral' : 'grc-status-inactive');
        }

        if (\Illuminate\Support\Str::contains($normalized, ['absent', 'invalid', 'missing', 'late', 'undertime', 'no time'])) {
            return 'grc-status-inactive';
        }

        if (\Illuminate\Support\Str::contains($normalized, ['progress', 'pending'])) {
            return 'grc-status-neutral';
        }

        return 'grc-status-active';
    };
@endphp

<div class="admin-page" wire:poll.visible.{{ $tablePollingIntervalSeconds }}s="$refresh">
    <div>
        <h2 class="text-xl font-bold tracking-tight text-zinc-900 dark:text-white lg:text-2xl">My Attendance</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Personal attendance history with time-in and time-out records.</p>
    </div>

    <section class="admin-card admin-table-panel overflow-hidden">
        <div class="overflow-x-auto" data-responsive-table="scroll">
            @if ($attendanceLogs->isEmpty())
                <div class="p-4">
                    <x-attendance-empty-state icon="clipboard-document-list" title="No attendance records yet." />
                </div>
            @else
                <flux:table class="w-full text-sm">
                    <flux:table.columns>
                        <flux:table.column class="whitespace-nowrap">Date</flux:table.column>
                        <flux:table.column class="whitespace-nowrap md:hidden">Time</flux:table.column>
                        <flux:table.column class="hidden whitespace-nowrap md:table-cell">Time In</flux:table.column>
                        <flux:table.column class="hidden whitespace-nowrap md:table-cell">Time Out</flux:table.column>
                        <flux:table.column class="hidden whitespace-nowrap md:table-cell">Duration</flux:table.column>
                        <flux:table.column class="whitespace-nowrap text-right md:text-left">Status</flux:table.column>
                        <flux:table.column class="hidden whitespace-nowrap md:table-cell">Method</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($attendanceLogs as $log)
                            @php
                                $duration = '--';
                                if ($log->time_in && $log->time_out) {
                                    $minutes = (int) $log->time_in->diffInMinutes($log->time_out);
                                    $duration = sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
                                } elseif ($log->time_in) {
                                    $duration = 'In progress';
                                }

                                $statusLabel = trim((string) ($log->status ?? ''));
                                if ($statusLabel === '') {
                                    $statusLabel = $log->time_out ? 'Completed' : ($log->time_in ? 'In Progress' : 'No attendance');
                                }
                                $statusClass = $resolveStatusTone($log->status, $log->time_in, $log->time_out);
                                $methodLabel = \Illuminate\Support\Str::of((string) ($log->method ?? 'manual_entry'))->replace('_', ' ')->headline();
                                $timeInShort = $log->time_in?->copy()->setTimezone($displayTimezone)->format('g:i A') ?? '--:--';
                                $timeOutShort = $log->time_out?->copy()->setTimezone($displayTimezone)->format('g:i A') ?? '--:--';
                            @endphp
                            <flux:table.row wire:key="student-attendance-row-{{ $log->id }}">
                                <flux:table.cell class="whitespace-nowrap font-medium text-zinc-900 dark:text-zinc-100">
                                    <div>{{ $log->log_date?->format('M d, Y') ?? '-' }}</div>
                                    <div class="text-[11px] font-normal text-zinc-500 dark:text-zinc-400 md:hidden">{{ $methodLabel }}</div>
                                </flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap text-zinc-600 dark:text-zinc-300 md:hidden">
                                    <div>{{ $timeInShort }} – {{ $timeOutShort }}</div>
                                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $duration }}</div>
                                </flux:table.cell>
                                <flux:table.cell class="hidden whitespace-nowrap text-zinc-600 dark:text-zinc-300 md:table-cell">{{ $log->time_in?->copy()->setTimezone($displayTimezone)->format('h:i:s A') ?? '--:--:--' }}</flux:table.cell>
                                <flux:table.cell class="hidden whitespace-nowrap text-zinc-600 dark:text-zinc-300 md:table-cell">{{ $log->time_out?->copy()->setTimezone($displayTimezone)->format('h:i:s A') ?? '--:--:--' }}</flux:table.cell>
                                <flux:table.cell class="hidden whitespace-nowrap text-zinc-600 dark:text-zinc-300 md:table-cell">{{ $duration }}</flux:table.cell>
                                <flux:table.cell class="whitespace-nowrap text-right md:text-left">
                                    <span class="grc-tag grc-status-badge {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </flux:table.cell>
                                <flux:table.cell class="hidden whitespace-nowrap text-zinc-600 dark:text-zinc-300 md:table-cell">
                                    {{ $methodLabel }}
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @endif
        </div>
        <x-attendance-pagination
            :paginator="$attendanceLogs"
            class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800"
        />
    </section>
</div>
