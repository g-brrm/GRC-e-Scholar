@php
    $totalRows = $attendanceLogs->total();
    $resolveStatusMeta = static function ($attendanceLog): array {
        $resolvedStatus = trim((string) ($attendanceLog->status ?? ''));

        if ($resolvedStatus === '') {
            $resolvedStatus = $attendanceLog->time_out
                ? 'Completed'
                : ($attendanceLog->time_in ? 'In Progress' : 'No Time In');
        }

        $normalizedStatus = \Illuminate\Support\Str::of($resolvedStatus)->lower()->toString();
        $isSuccess = \Illuminate\Support\Str::contains($normalizedStatus, ['present', 'complete', 'on-time']);
        $isProgress = \Illuminate\Support\Str::contains($normalizedStatus, ['progress']);
        $isWarning = \Illuminate\Support\Str::contains($normalizedStatus, ['late', 'undertime']);
        $isDanger = \Illuminate\Support\Str::contains($normalizedStatus, ['absent', 'missing', 'no time', 'invalid', 'no work']);

        $statusClasses = match (true) {
            $isSuccess => 'bg-emerald-100 text-emerald-700 border-emerald-200',
            $isProgress => 'bg-blue-100 text-blue-700 border-blue-200',
            $isWarning => 'bg-amber-100 text-amber-700 border-amber-200',
            $isDanger => 'bg-rose-100 text-rose-700 border-rose-200',
            default => 'bg-gray-100 text-gray-700 border-gray-200',
        };

        $statusIcon = match (true) {
            $isSuccess => 'check',
            $isProgress => 'clock',
            $isWarning => 'warning',
            $isDanger => 'x',
            default => 'info',
        };

        return compact('resolvedStatus', 'statusClasses', 'statusIcon');
    };
@endphp

<div class="space-y-6">
    <section class="bg-white p-6 shadow-sm ring-1 ring-cyan-100 sm:rounded-lg">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Attendance History</h2>
                <p class="mt-1 text-sm text-gray-600">Track check-in and check-out records with durations and entry method details.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wide">
                <span class="grc-tag rounded-full border border-gray-200 bg-gray-100 px-3 py-1 text-gray-700">
                    {{ number_format($totalRows) }} {{ \Illuminate\Support\Str::plural('Record', $totalRows) }}
                </span>
                <span class="grc-tag rounded-full border border-gray-200 bg-gray-100 px-3 py-1 text-gray-700">
                    {{ now()->format('M d, Y') }}
                </span>
            </div>
        </div>
    </section>

    <section class="admin-table-panel overflow-hidden bg-white shadow-sm ring-1 ring-cyan-100 sm:rounded-lg">
        <div class="overflow-x-auto" data-responsive-table="scroll" role="region" aria-label="Attendance history table" tabindex="0">
            <table class="min-w-full">
                <thead class="bg-gradient-to-r from-cyan-50 to-teal-50">
                    <tr class="border-b border-gray-200">
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Date</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Time In</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Time Out</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Duration</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Status</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Method</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($attendanceLogs as $attendanceLog)
                            @php
                                ['resolvedStatus' => $resolvedStatus, 'statusClasses' => $statusClasses, 'statusIcon' => $statusIcon] = $resolveStatusMeta($attendanceLog);

                                $durationLabel = '--';
                                if ($attendanceLog->time_in && $attendanceLog->time_out) {
                                    $minutes = (int) $attendanceLog->time_in->diffInMinutes($attendanceLog->time_out);
                                    $durationLabel = sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
                                } elseif ($attendanceLog->time_in) {
                                    $durationLabel = 'Ongoing';
                                }

                                $methodLabel = \Illuminate\Support\Str::of((string) ($attendanceLog->method ?: 'manual'))
                                    ->replace('_', ' ')
                                    ->title()
                                    ->toString();
                            @endphp

                        <tr class="transition-colors hover:bg-cyan-50/40">
                            <td class="whitespace-nowrap px-4 py-4">
                                <p class="font-semibold text-gray-900">{{ $attendanceLog->log_date?->format('M d, Y') }}</p>
                                <p class="text-xs text-gray-500">{{ $attendanceLog->log_date?->format('l') }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm font-semibold text-gray-800">{{ $attendanceLog->time_in?->format('h:i:s A') ?? '--:--:--' }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm font-semibold text-gray-800">{{ $attendanceLog->time_out?->format('h:i:s A') ?? '--:--:--' }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm font-semibold text-gray-800">{{ $durationLabel }}</td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span class="grc-tag inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
                                    @include('portal.partials.status-icon', ['statusIcon' => $statusIcon])
                                    <span>{{ $resolvedStatus }}</span>
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-sm font-semibold text-gray-700">{{ $methodLabel }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-0">
                                <x-attendance-empty-state
                                    icon="clipboard-document-list"
                                    title="No attendance records yet."
                                    description="Your entries will appear here once attendance starts getting logged."
                                    class="[--admin-text:#111827] [--admin-text-muted:#4b5563]"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($attendanceLogs->hasPages())
        <section class="bg-white p-4 shadow-sm sm:rounded-lg">
            {{ $attendanceLogs->onEachSide(1)->links() }}
        </section>
    @endif
</div>
