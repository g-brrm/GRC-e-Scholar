<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Attendance Logs Export</title>
    <style>
        :root {
            color-scheme: light;
            --text: #111827;
            --muted: #6b7280;
            --border: #d1d5db;
            --bg-head: #f3f4f6;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", system-ui, "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            color: var(--text);
            background: #ffffff;
        }

        h1 {
            margin: 0;
            font-size: 22px;
        }

        .meta {
            margin-top: 6px;
            font-size: 12px;
            color: var(--muted);
        }

        .filters {
            margin-top: 16px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 6px 16px;
            font-size: 12px;
        }

        .filters span {
            color: var(--muted);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            font-size: 11px;
        }

        th, td {
            border: 1px solid var(--border);
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: var(--bg-head);
            font-weight: 700;
            white-space: nowrap;
        }

        tr:nth-child(even) td {
            background: #fafafa;
        }

        @media print {
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <h1>GRC Attendance Logs</h1>
    <p class="meta">
        Generated at {{ $generatedAt->setTimezone($displayTimezone)->format('Y-m-d h:i:s A') }}
        ({{ $displayTimezone }})
    </p>

    <div class="filters">
        <div><span>Search:</span> {{ $filters['search'] !== '' ? $filters['search'] : '-' }}</div>
        <div><span>Department:</span> {{ $filters['department'] !== 'all' ? $filters['department'] : 'All' }}</div>
        <div><span>Type:</span> {{ $filters['type'] !== 'all' ? $filters['type'] : 'All' }}</div>
        <div><span>Status:</span> {{ $filters['status'] !== 'all' ? $filters['status'] : 'All' }}</div>
        <div><span>Term Scope:</span> {{ $filters['term'] }}</div>
        <div><span>Date Range:</span> {{ ($filters['from'] !== '' || $filters['to'] !== '') ? (($filters['from'] !== '' ? $filters['from'] : '...').' to '.($filters['to'] !== '' ? $filters['to'] : '...')) : 'All Dates' }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Name</th>
                <th>Type</th>
                <th>Department</th>
                <th>Academic Term</th>
                <th>Log Date</th>
                <th>Time In</th>
                <th>Time Out</th>
                <th>Status</th>
                <th>Method</th>
                <th>Recorded By</th>
                <th>Updated</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->user?->user_code ?? '-' }}</td>
                    <td>{{ $log->user?->name ?? '-' }}</td>
                    <td>{{ $log->scannerType() }}</td>
                    <td>{{ $log->user?->department?->name ?? '-' }}</td>
                    <td>{{ $log->academicTerm?->label ?? '-' }}</td>
                    <td>{{ $log->log_date?->format('Y-m-d') ?? '-' }}</td>
                    <td>{{ $log->time_in?->copy()->setTimezone($displayTimezone)->format('h:i:s A') ?? '-' }}</td>
                    <td>{{ $log->time_out?->copy()->setTimezone($displayTimezone)->format('h:i:s A') ?? '-' }}</td>
                    <td>{{ $log->status ?? 'No Status' }}</td>
                    <td>{{ \Illuminate\Support\Str::of((string) $log->method)->replace(['_', '-'], ' ')->headline() }}</td>
                    <td>{{ $log->recorder?->name ?? '-' }}</td>
                    <td>{{ $log->updated_at?->copy()->setTimezone($displayTimezone)->format('Y-m-d h:i:s A') ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12">No attendance logs found for the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        window.addEventListener('load', () => {
            window.print();
        });
    </script>
</body>
</html>
