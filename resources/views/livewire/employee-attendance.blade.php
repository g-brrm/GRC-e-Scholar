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
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">My Attendance</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Personal attendance history with time-in and time-out records.</p>
        </div>
    </div>

    <section class="admin-card">
        <div class="admin-table-panel">
            <div class="overflow-x-auto scrollbar-hide">
                <flux:table class="min-w-full text-sm">
                <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Time In</flux:table.column>
                        <flux:table.column>Time Out</flux:table.column>
                        <flux:table.column>Duration</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column>Method</flux:table.column>
                    </flux:table.columns>
                <flux:table.rows>
                    @forelse ($attendanceLogs as $log)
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
                        @endphp
                        <flux:table.row>
                            <flux:table.cell class="font-medium text-zinc-900 dark:text-zinc-100">{{ $log->log_date?->format('M d, Y') ?? '-' }}</flux:table.cell>
                            <flux:table.cell class="text-zinc-600">{{ $log->time_in?->copy()->setTimezone($displayTimezone)->format('h:i:s A') ?? '--:--:--' }}</flux:table.cell>
                            <flux:table.cell class="text-zinc-600">{{ $log->time_out?->copy()->setTimezone($displayTimezone)->format('h:i:s A') ?? '--:--:--' }}</flux:table.cell>
                            <flux:table.cell class="text-zinc-600">{{ $duration }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="grc-tag grc-status-badge {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell class="text-zinc-600">
                                {{ \Illuminate\Support\Str::of((string) ($log->method ?? 'manual_entry'))->replace('_', ' ')->headline() }}
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state icon="clipboard-document-list" title="No attendance records yet." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
                </flux:table>
            </div>
        </div>
        <x-attendance-pagination
            :paginator="$attendanceLogs"
            class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800"
        />
    </section>
</div>
