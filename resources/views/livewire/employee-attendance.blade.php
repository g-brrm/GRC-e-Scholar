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

<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">My Attendance</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Personal attendance history with time-in and time-out records.</p>
        </div>
        <flux:button size="sm" variant="ghost" href="{{ route('employee.dashboard') }}" wire:navigate>
            Back to Dashboard
        </flux:button>
    </div>

    <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-left">Time In</th>
                        <th class="px-4 py-3 text-left">Time Out</th>
                        <th class="px-4 py-3 text-left">Duration</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Method</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($attendanceLogs as $log)
                        @php
                            $duration = '--';
                            if ($log->time_in && $log->time_out) {
                                $minutes = $log->time_in->diffInMinutes($log->time_out);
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
                        <tr>
                            <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $log->log_date?->format('M d, Y') ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $log->time_in?->copy()->setTimezone($displayTimezone)->format('h:i:s A') ?? '--:--:--' }}</td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $log->time_out?->copy()->setTimezone($displayTimezone)->format('h:i:s A') ?? '--:--:--' }}</td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $duration }}</td>
                            <td class="px-4 py-3">
                                <span class="grc-status-badge {{ $statusClass }}">
                                    @if ($statusClass === 'grc-status-active')
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                        </svg>
                                    @elseif ($statusClass === 'grc-status-inactive')
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                        </svg>
                                    @endif
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                                {{ \Illuminate\Support\Str::of((string) ($log->method ?? 'manual_entry'))->replace('_', ' ')->headline() }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No attendance records yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($attendanceLogs->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                {{ $attendanceLogs->links() }}
            </div>
        @endif
    </section>
</div>
