<x-layouts::app :title="__('Dashboard')">
    @php
        $totalUsers = \App\Models\User::count();
        $activeUsers = \App\Models\User::whereNotNull('email_verified_at')->count();
        $inactiveUsers = max($totalUsers - $activeUsers, 0);
        $academicTerms = collect();
        $activeTermId = null;
        $formatAcademicTerm = static fn (object $term): string => sprintf(
            'AY %d-%d - %s',
            (int) $term->academic_year_start,
            (int) $term->academic_year_end,
            (string) $term->semester
        );
        $selectedAcademicTermLabel = 'Current Active Term';

        if (\Illuminate\Support\Facades\Schema::hasTable('academic_terms')) {
            $academicTerms = \Illuminate\Support\Facades\DB::table('academic_terms')
                ->select(['id', 'academic_year_start', 'academic_year_end', 'semester', 'is_active'])
                ->orderByDesc('is_active')
                ->orderByDesc('academic_year_start')
                ->orderByRaw("FIELD(semester, '1st Semester', '2nd Semester', 'Summer')")
                ->get();

            $activeTermId = $academicTerms->firstWhere('is_active', 1)?->id
                ?? $academicTerms->first()?->id;

        }

        $trendDates = collect(range(13, 0))
            ->map(fn (int $daysAgo) => now()->subDays($daysAgo)->startOfDay())
            ->values();

        $trendLabels = $trendDates
            ->map(fn (\Carbon\CarbonInterface $date) => $date->format('M d'))
            ->all();

        $totalLogsSeries = array_fill(0, $trendDates->count(), 0);
        $completedLogsSeries = array_fill(0, $trendDates->count(), 0);

        if (\Illuminate\Support\Facades\Schema::hasTable('attendance_logs')) {
            $trendStart = $trendDates->first()->toDateString();

            $hasLogDateColumn = \Illuminate\Support\Facades\Schema::hasColumn('attendance_logs', 'log_date');
            $hasAttendanceDateColumn = \Illuminate\Support\Facades\Schema::hasColumn('attendance_logs', 'attendance_date');
            $hasCreatedAtColumn = \Illuminate\Support\Facades\Schema::hasColumn('attendance_logs', 'created_at');
            $hasTimeOutColumn = \Illuminate\Support\Facades\Schema::hasColumn('attendance_logs', 'time_out');

            $dateExpression = null;

            if ($hasLogDateColumn) {
                $dateExpression = 'log_date';
            } elseif ($hasAttendanceDateColumn && $hasCreatedAtColumn) {
                $dateExpression = 'COALESCE(attendance_date, created_at)';
            } elseif ($hasAttendanceDateColumn) {
                $dateExpression = 'attendance_date';
            } elseif ($hasCreatedAtColumn) {
                $dateExpression = 'created_at';
            }

            if ($dateExpression !== null) {
                $completedLogsSelect = $hasTimeOutColumn
                    ? 'SUM(CASE WHEN time_out IS NOT NULL THEN 1 ELSE 0 END) as completed_logs'
                    : '0 as completed_logs';

                $attendanceRows = \Illuminate\Support\Facades\DB::table('attendance_logs')
                    ->selectRaw(
                        "DATE({$dateExpression}) as day,
                        COUNT(*) as total_logs,
                        {$completedLogsSelect}"
                    )
                    ->whereDate(\Illuminate\Support\Facades\DB::raw($dateExpression), '>=', $trendStart)
                    ->groupBy('day')
                    ->get()
                    ->keyBy('day');

                foreach ($trendDates as $index => $trendDate) {
                    $dayKey = $trendDate->toDateString();
                    $row = $attendanceRows->get($dayKey);

                    if ($row === null) {
                        continue;
                    }

                    $totalLogsSeries[$index] = (int) ($row->total_logs ?? 0);
                    $completedLogsSeries[$index] = (int) ($row->completed_logs ?? 0);
                }
            }
        }

        $todayAttendanceLogs = (int) end($totalLogsSeries);
        $maxSeriesValue = max(1, max($totalLogsSeries), max($completedLogsSeries));

        $chartWidth = 980;
        $chartHeight = 300;
        $paddingLeft = 24;
        $paddingRight = 12;
        $paddingTop = 14;
        $paddingBottom = 30;
        $plotWidth = $chartWidth - $paddingLeft - $paddingRight;
        $plotHeight = $chartHeight - $paddingTop - $paddingBottom;
        $pointCount = max(count($trendLabels) - 1, 1);

        $plotPoint = static function (int $index, int $value) use ($paddingLeft, $paddingTop, $plotWidth, $plotHeight, $pointCount, $maxSeriesValue): string {
            $x = $paddingLeft + (($plotWidth / $pointCount) * $index);
            $y = $paddingTop + $plotHeight - (($value / $maxSeriesValue) * $plotHeight);
            return number_format($x, 2, '.', '').','.number_format($y, 2, '.', '');
        };

        $totalPolylinePoints = collect($totalLogsSeries)
            ->map(fn (int $value, int $index) => $plotPoint($index, $value))
            ->implode(' ');

        $completedPolylinePoints = collect($completedLogsSeries)
            ->map(fn (int $value, int $index) => $plotPoint($index, $value))
            ->implode(' ');
    @endphp

    <div class="space-y-6">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Dashboard</h1>

        <div class="max-w-sm space-y-2">
            <label class="block text-sm font-semibold text-zinc-900 dark:text-zinc-100">Academic Year & Semester</label>
            <div
                x-data="{
                    open: false,
                    activeTermId: '{{ $activeTermId }}',
                    selectedFilter: 'active',
                    selectedTermId: '{{ $activeTermId }}',
                    selectedTermLabel: @js($selectedAcademicTermLabel)
                }"
                class="relative z-20"
            >
                <button
                    type="button"
                    @click="open = !open"
                    @keydown.escape.window="open = false"
                    class="group flex h-10 w-full items-center justify-between rounded-xl border border-zinc-300 bg-white px-3 text-left shadow-sm transition hover:border-zinc-400 focus-visible:border-sky-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/30 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:border-zinc-600"
                    :class="open ? 'ring-2 ring-sky-500/25 border-sky-500' : ''"
                    aria-haspopup="listbox"
                    :aria-expanded="open"
                >
                    <span class="min-w-0 flex-1 truncate text-base font-semibold text-zinc-900 dark:text-zinc-100" x-text="selectedTermLabel">
                    </span>
                    <span class="ml-3 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-zinc-500/70 transition group-hover:text-zinc-700 dark:text-zinc-400/70 dark:group-hover:text-zinc-200" :class="open ? 'text-zinc-700 dark:text-zinc-200' : ''">
                        <svg
                            aria-hidden="true"
                            class="h-4 w-4 transition-transform duration-150"
                            :class="open ? 'rotate-180' : ''"
                            viewBox="0 0 20 20"
                            fill="none"
                        >
                            <path d="M6 8l4 4 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </button>

                <div
                    x-show="open"
                    x-transition.origin.top
                    @click.outside="open = false"
                    class="absolute z-50 mt-2 w-full rounded-xl border border-zinc-200 bg-white p-1.5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900"
                    role="listbox"
                    style="display: none;"
                >
                    <button
                        type="button"
                        @click="selectedFilter = 'active'; selectedTermId = activeTermId; selectedTermLabel = 'Current Active Term'; open = false"
                        class="term-option term-option-primary"
                        :data-selected="selectedFilter === 'active' ? 'true' : 'false'"
                    >
                        <span class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-emerald-400" style="width: 1rem; height: 1rem; min-width: 1rem; min-height: 1rem; display: inline-block;" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.78-9.72a.75.75 0 0 0-1.06-1.06L9.25 10.69 7.78 9.22a.75.75 0 0 0-1.06 1.06l2 2a.75.75 0 0 0 1.06 0l4-4Z" clip-rule="evenodd"/>
                            </svg>
                            <span>Current Active Term</span>
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="selectedFilter = 'all'; selectedTermId = null; selectedTermLabel = 'Show All Academic Terms'; open = false"
                        class="term-option term-option-muted mt-1"
                        :data-selected="selectedFilter === 'all' ? 'true' : 'false'"
                    >
                        <span class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-zinc-400" style="width: 1rem; height: 1rem; min-width: 1rem; min-height: 1rem; display: inline-block;" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M3 4.75A1.75 1.75 0 0 1 4.75 3h10.5A1.75 1.75 0 0 1 17 4.75v2.5A1.75 1.75 0 0 1 15.25 9H4.75A1.75 1.75 0 0 1 3 7.25v-2.5ZM3 12.75A1.75 1.75 0 0 1 4.75 11h10.5A1.75 1.75 0 0 1 17 12.75v2.5A1.75 1.75 0 0 1 15.25 17H4.75A1.75 1.75 0 0 1 3 15.25v-2.5Z"/>
                            </svg>
                            <span>Show All Academic Terms</span>
                        </span>
                    </button>

                    @foreach ($academicTerms as $term)
                        @php
                            $optionLabel = $formatAcademicTerm($term);
                        @endphp
                        <button
                            type="button"
                            @click="selectedFilter = 'term'; selectedTermId = '{{ $term->id }}'; selectedTermLabel = @js($optionLabel); open = false"
                            class="term-option term-option-primary mt-1"
                            :data-selected="selectedFilter === 'term' && selectedTermId === '{{ $term->id }}' ? 'true' : 'false'"
                        >
                            <span class="inline-flex items-center gap-2">
                                <svg class="h-4 w-4 shrink-0 text-sky-400" style="width: 1rem; height: 1rem; min-width: 1rem; min-height: 1rem; display: inline-block;" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.75 3a.75.75 0 0 1 .75.75V5h7V3.75a.75.75 0 0 1 1.5 0V5h.25A2.25 2.25 0 0 1 18 7.25v8.5A2.25 2.25 0 0 1 15.75 18h-11.5A2.25 2.25 0 0 1 2 15.75v-8.5A2.25 2.25 0 0 1 4.25 5h.25V3.75A.75.75 0 0 1 5.75 3ZM3.5 9.5v6.25c0 .414.336.75.75.75h11.5a.75.75 0 0 0 .75-.75V9.5h-13Z" clip-rule="evenodd"/>
                                </svg>
                                <span>{{ $optionLabel }}</span>
                                @if ((int) $term->id === (int) $activeTermId)
                                    <span class="ml-auto rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Active</span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <h2 class="text-2xl font-bold text-zinc-900 dark:text-white">Dashboard Overview</h2>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Total Users</p>
                <p class="mt-2 text-4xl font-bold text-zinc-900 dark:text-white">{{ $totalUsers }}</p>
                <p class="mt-4 inline-flex items-center gap-2 text-sm font-medium leading-none text-sky-500">
                    <svg class="h-4 w-4 shrink-0 translate-y-[0.5px]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M8.75 17.5s-1.25 0-1.25-1.25 1.25-5 6.25-5 6.25 3.75 6.25 5-1.25 1.25-1.25 1.25zm5-7.5a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5m-7.23 7.5A2.8 2.8 0 0 1 6.25 16.25c0-1.694.85-3.438 2.42-4.65A7.9 7.9 0 0 0 6.25 11.25c-5 0-6.25 3.75-6.25 5S1.25 17.5 1.25 17.5zM5.625 10a3.125 3.125 0 1 0 0-6.25 3.125 3.125 0 0 0 0 6.25"/>
                    </svg>
                    <span class="leading-none">All registered accounts</span>
                </p>
            </article>

            <article class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Active Users</p>
                <p class="mt-2 text-4xl font-bold text-zinc-900 dark:text-white">{{ $activeUsers }}</p>
                <p class="mt-4 inline-flex items-center gap-2 text-sm font-medium leading-none text-emerald-500">
                    <svg class="h-4 w-4 shrink-0 translate-y-[0.5px]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M20 10A10 10 0 1 1 0 10a10 10 0 0 1 20 0m-4.96-3.79a.94.94 0 0 0-1.35.028L9.346 11.77 6.73 9.153a.94.94 0 0 0-1.326 1.327l3.307 3.307a.94.94 0 0 0 1.348-.025l4.99-6.238a.94.94 0 0 0-.01-1.314z"/>
                    </svg>
                    <span class="leading-none">Accounts that can log in</span>
                </p>
            </article>

            <article class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Inactive Users</p>
                <p class="mt-2 text-4xl font-bold text-zinc-900 dark:text-white">{{ $inactiveUsers }}</p>
                <p class="mt-4 inline-flex items-center gap-2 text-sm font-medium leading-none text-rose-500">
                    <svg class="h-4 w-4 shrink-0 translate-y-[0.5px]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M18.75 10a8.72 8.72 0 0 0-2.137-5.73L4.27 16.614A8.75 8.75 0 0 0 18.75 10M3.387 15.73 15.73 3.387A8.75 8.75 0 0 0 3.387 15.73ZM20 10A10 10 0 1 1 0 10a10 10 0 0 1 20 0"/>
                    </svg>
                    <span class="leading-none">Accounts currently disabled</span>
                </p>
            </article>

            <article class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Today's Attendance Logs</p>
                <p class="mt-2 text-4xl font-bold text-zinc-900 dark:text-white">{{ $todayAttendanceLogs }}</p>
                <p class="mt-4 inline-flex items-center gap-2 text-sm font-medium leading-none text-blue-500">
                    <svg class="h-4 w-4 shrink-0 translate-y-[0.5px]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M20 10A10 10 0 1 1 0 10a10 10 0 0 1 20 0M10 4.375a.625.625 0 0 0-1.25 0v6.875c0 .223.119.43.315.542l4.375 2.5a.625.625 0 0 0 .62-1.086L10 10.887z"/>
                    </svg>
                    <span class="leading-none">Recorded time-in/time-out entries today</span>
                </p>
            </article>
        </div>

        <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                <h3 class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">Attendance Trend (Last 14 Days)</h3>
            </header>
            <div class="p-5">
                <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-950">
                    <svg
                        class="min-w-[980px]"
                        viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}"
                        role="img"
                        aria-label="Attendance trend chart"
                    >
                        <line
                            x1="{{ $paddingLeft }}"
                            y1="{{ $paddingTop }}"
                            x2="{{ $chartWidth - $paddingRight }}"
                            y2="{{ $paddingTop }}"
                            stroke="rgba(113, 113, 122, 0.35)"
                            stroke-width="1"
                        />

                        <line
                            x1="{{ $paddingLeft }}"
                            y1="{{ $paddingTop + $plotHeight }}"
                            x2="{{ $chartWidth - $paddingRight }}"
                            y2="{{ $paddingTop + $plotHeight }}"
                            stroke="rgba(113, 113, 122, 0.35)"
                            stroke-width="1"
                        />

                        <polyline
                            points="{{ $totalPolylinePoints }}"
                            fill="none"
                            stroke="#3b82f6"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />

                        <polyline
                            points="{{ $completedPolylinePoints }}"
                            fill="none"
                            stroke="#10b981"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />

                        @foreach ($totalLogsSeries as $index => $value)
                            @php
                                [$cx, $cy] = explode(',', $plotPoint($index, (int) $value));
                            @endphp
                            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="2.4" fill="#3b82f6" />
                        @endforeach

                        @foreach ($completedLogsSeries as $index => $value)
                            @php
                                [$cx, $cy] = explode(',', $plotPoint($index, (int) $value));
                            @endphp
                            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="2.1" fill="#10b981" />
                        @endforeach

                        @foreach ($trendLabels as $index => $label)
                            @php
                                [$labelX] = explode(',', $plotPoint($index, 0));
                            @endphp
                            <text
                                x="{{ $labelX }}"
                                y="{{ $chartHeight - 8 }}"
                                text-anchor="middle"
                                font-size="11"
                                fill="#71717a"
                            >
                                {{ $label }}
                            </text>
                        @endforeach
                    </svg>
                </div>
                <div class="mt-3 flex items-center gap-4 text-xs text-zinc-500 dark:text-zinc-400">
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded bg-blue-500"></span>Total Logs</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded bg-emerald-500"></span>Completed (With Time Out)</span>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Recent Activities</h3>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Latest attendance records in the system</p>
            </header>

            <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                <div class="ml-auto w-40 rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950">Search</div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                        <tr>
                            <th class="px-4 py-3 text-left">Recorded</th>
                            <th class="px-4 py-3 text-left">User</th>
                            <th class="px-4 py-3 text-left">Attendance Date</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-left">Method</th>
                            <th class="px-4 py-3 text-left">Recorded By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <tr>
                            <td class="px-4 py-3">2 months ago</td>
                            <td class="px-4 py-3">Ian Torpol</td>
                            <td class="px-4 py-3">Feb 20, 2026</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold leading-none text-rose-700 bg-rose-100 dark:bg-rose-900/40 dark:text-rose-300">
                                    <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                        <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                    </svg>
                                    <span>Invalid / No Work</span>
                                </span>
                            </td>
                            <td class="px-4 py-3"><span class="rounded bg-amber-100 px-2 py-1 text-xs text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">Manual Id Entry</span></td>
                            <td class="px-4 py-3">Super Admin</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3">2 months ago</td>
                            <td class="px-4 py-3">Juan Delacruz</td>
                            <td class="px-4 py-3">Feb 20, 2026</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold leading-none text-blue-700 bg-blue-100 dark:bg-blue-900/40 dark:text-blue-300">
                                    <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                        <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z" />
                                    </svg>
                                    <span>In Progress</span>
                                </span>
                            </td>
                            <td class="px-4 py-3"><span class="rounded bg-amber-100 px-2 py-1 text-xs text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">Manual Id Entry</span></td>
                            <td class="px-4 py-3">Super Admin</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3">2 months ago</td>
                            <td class="px-4 py-3">New1 Sample</td>
                            <td class="px-4 py-3">Feb 11, 2026</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold leading-none text-rose-700 bg-rose-100 dark:bg-rose-900/40 dark:text-rose-300">
                                    <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                        <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                    </svg>
                                    <span>Invalid / No Work</span>
                                </span>
                            </td>
                            <td class="px-4 py-3"><span class="rounded bg-amber-100 px-2 py-1 text-xs text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">Manual Id Entry</span></td>
                            <td class="px-4 py-3">Super Admin</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-zinc-200 px-5 py-3 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                <div class="rounded border border-zinc-300 px-3 py-1 dark:border-zinc-700">Per page 5</div>
                <div class="rounded border border-zinc-300 px-3 py-1 dark:border-zinc-700">Next</div>
            </div>
        </section>
    </div>
</x-layouts::app>
