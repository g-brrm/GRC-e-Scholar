<x-layouts::app :title="__('Academic Terms')">
    @php
        $terms = collect();

        if (\Illuminate\Support\Facades\Schema::hasTable('academic_terms')) {
            $hasStartsOn = \Illuminate\Support\Facades\Schema::hasColumn('academic_terms', 'starts_on');
            $hasEndsOn = \Illuminate\Support\Facades\Schema::hasColumn('academic_terms', 'ends_on');
            $hasStartDate = \Illuminate\Support\Facades\Schema::hasColumn('academic_terms', 'start_date');
            $hasEndDate = \Illuminate\Support\Facades\Schema::hasColumn('academic_terms', 'end_date');

            $selects = ['id', 'academic_year_start', 'academic_year_end', 'semester', 'is_active'];

            if ($hasStartsOn) {
                $selects[] = 'starts_on';
            } elseif ($hasStartDate) {
                $selects[] = \Illuminate\Support\Facades\DB::raw('start_date as starts_on');
            }

            if ($hasEndsOn) {
                $selects[] = 'ends_on';
            } elseif ($hasEndDate) {
                $selects[] = \Illuminate\Support\Facades\DB::raw('end_date as ends_on');
            }

            $terms = \Illuminate\Support\Facades\DB::table('academic_terms')
                ->select($selects)
                ->orderByDesc('is_active')
                ->orderByDesc('academic_year_start')
                ->get()
                ->map(static function (object $term): object {
                    $formatDate = static function (?string $date): string {
                        if (blank($date)) {
                            return '-';
                        }

                        try {
                            return \Carbon\Carbon::parse($date)->format('M d, Y');
                        } catch (\Throwable $exception) {
                            return '-';
                        }
                    };

                    return (object) [
                        'id' => $term->id ?? null,
                        'academic_year' => sprintf('%d-%d', (int) $term->academic_year_start, (int) $term->academic_year_end),
                        'semester' => (string) ($term->semester ?? '-'),
                        'starts_on' => $formatDate($term->starts_on ?? null),
                        'ends_on' => $formatDate($term->ends_on ?? null),
                        'is_active' => (bool) ($term->is_active ?? false),
                    ];
                });
        }

        if ($terms->isEmpty()) {
            $terms = collect([
                (object) [
                    'id' => 1,
                    'academic_year' => '2026-2027',
                    'semester' => '1st Semester',
                    'starts_on' => '-',
                    'ends_on' => '-',
                    'is_active' => true,
                ],
                (object) [
                    'id' => 2,
                    'academic_year' => '2025-2026',
                    'semester' => '2nd Semester',
                    'starts_on' => '-',
                    'ends_on' => '-',
                    'is_active' => false,
                ],
            ]);
        }

        $totalTerms = $terms->count();
        $showingFrom = $totalTerms > 0 ? 1 : 0;
        $showingTo = $totalTerms;
    @endphp

    <style>
        .at-match th {
            font-size: 13px !important;
            line-height: 1.15 !important;
            font-weight: 700 !important;
        }

        .at-match .at-year {
            font-size: 14px !important;
            line-height: 1.15 !important;
            font-weight: 700 !important;
        }

        .at-match .at-cell {
            font-size: 14px !important;
            line-height: 1.15 !important;
        }

        .at-match .at-semester-badge {
            font-size: 12px !important;
            line-height: 1.15 !important;
            font-weight: 600 !important;
            padding: 2px 8px !important;
            border-radius: 7px !important;
            border: 1px solid rgba(58, 157, 222, 0.7) !important;
            color: #65c8ff !important;
            background: rgba(22, 109, 168, 0.22) !important;
        }

        .at-match .at-active-icon {
            width: 20px !important;
            height: 20px !important;
        }

        .at-match .at-actions {
            font-size: 14px !important;
            line-height: 1.1 !important;
            font-weight: 600 !important;
        }

        .at-match .at-actions svg {
            width: 16px !important;
            height: 16px !important;
        }
    </style>

    <div class="space-y-4">
        <div class="flex items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 text-sm font-medium text-zinc-400 dark:text-zinc-500">
                    <span>Academic Terms</span>
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M8 5l5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span>List</span>
                </div>
                <h1 class="mt-1 text-5xl font-bold tracking-tight text-zinc-900 dark:text-white">Academic Terms</h1>
            </div>

            <button
                type="button"
                class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:opacity-95"
                style="background-color: #1197e8;"
            >
                New academic term
            </button>
        </div>

        <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                <div class="ml-auto flex w-full max-w-xs items-center gap-2">
                    <div class="flex min-w-0 flex-1 items-center gap-2 rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-400">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <circle cx="9" cy="9" r="6.5" stroke="currentColor" stroke-width="1.6" />
                            <path d="M14 14l3 3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                        </svg>
                        <span>Search</span>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-zinc-300 bg-white text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-400"
                        aria-label="View options"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M3 4.5A1.5 1.5 0 0 1 4.5 3h2A1.5 1.5 0 0 1 8 4.5v11A1.5 1.5 0 0 1 6.5 17h-2A1.5 1.5 0 0 1 3 15.5zm9 0A1.5 1.5 0 0 1 13.5 3h2A1.5 1.5 0 0 1 17 4.5v11a1.5 1.5 0 0 1-1.5 1.5h-2A1.5 1.5 0 0 1 12 15.5z" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="at-match w-full table-fixed text-sm">
                    <colgroup>
                        <col class="w-[20%]">
                        <col class="w-[17%]">
                        <col class="w-[16%]">
                        <col class="w-[16%]">
                        <col class="w-[10%]">
                        <col class="w-[21%]">
                    </colgroup>
                    <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                        <tr>
                            <th class="px-6 py-4 text-left text-sm font-semibold whitespace-nowrap">Academic Year</th>
                            <th class="px-6 py-4 text-left text-sm font-semibold whitespace-nowrap">Semester</th>
                            <th class="px-6 py-4 text-left text-sm font-semibold whitespace-nowrap">
                                <span class="inline-flex items-center gap-1">
                                    Starts on
                                    <svg class="h-3 w-3 text-zinc-400 dark:text-zinc-500" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                        <path d="M2.5 4.5 6 8l3.5-3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-semibold whitespace-nowrap">
                                <span class="inline-flex items-center gap-1">
                                    Ends on
                                    <svg class="h-3 w-3 text-zinc-400 dark:text-zinc-500" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                        <path d="M2.5 4.5 6 8l3.5-3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-semibold whitespace-nowrap">Active</th>
                            <th class="px-6 py-4 text-right text-sm font-semibold whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach ($terms as $term)
                            <tr>
                                <td class="at-year px-6 py-3 text-2xl font-semibold text-zinc-900 dark:text-zinc-100 whitespace-nowrap">{{ $term->academic_year }}</td>
                                <td class="px-6 py-3 whitespace-nowrap">
                                    <span class="at-semester-badge inline-flex items-center rounded-md border border-sky-500/45 bg-sky-500/10 px-2 py-0.5 text-xs font-semibold text-sky-400 dark:border-sky-400/45 dark:bg-sky-500/15 dark:text-sky-300">
                                        {{ $term->semester }}
                                    </span>
                                </td>
                                <td class="at-cell px-6 py-3 text-sm text-zinc-500 dark:text-zinc-400 whitespace-nowrap">{{ $term->starts_on }}</td>
                                <td class="at-cell px-6 py-3 text-sm text-zinc-500 dark:text-zinc-400 whitespace-nowrap">{{ $term->ends_on }}</td>
                                <td class="px-6 py-3 whitespace-nowrap">
                                    @if ($term->is_active)
                                        <span class="inline-flex items-center text-emerald-500 dark:text-emerald-400" title="Active">
                                            <svg class="at-active-icon h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <circle cx="10" cy="10" r="8.25" stroke="currentColor" stroke-width="1.5" />
                                                <path d="m6.8 10.2 2.1 2.1 4.3-4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center text-rose-500 dark:text-rose-400" title="Inactive">
                                            <svg class="at-active-icon h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <circle cx="10" cy="10" r="8.25" stroke="currentColor" stroke-width="1.5" />
                                                <path d="m7 7 6 6m0-6-6 6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                            </svg>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 whitespace-nowrap">
                                    <div class="relative flex justify-end" x-data="{ open: false }">
                                        <button
                                            type="button"
                                            @click="open = !open"
                                            @click.outside="open = false"
                                            @keydown.escape.window="open = false"
                                            class="at-actions inline-flex h-10 w-28 items-center justify-center rounded-xl border border-zinc-700 bg-zinc-900 px-3 text-zinc-100 shadow-sm transition hover:border-zinc-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/25"
                                            :class="open ? 'border-sky-500 ring-2 ring-sky-500/25' : ''"
                                            :aria-expanded="open"
                                            aria-haspopup="true"
                                        >
                                            <span>Actions</span>
                                        </button>

                                        <div
                                            x-cloak
                                            x-show="open"
                                            x-transition.origin.top.right
                                            class="absolute right-full top-0 z-50 mr-2 w-44 rounded-xl border border-zinc-700 bg-zinc-900 p-1.5 shadow-2xl"
                                        >
                                            <a
                                                href="#"
                                                @click="if (!{{ $term->is_active ? 'true' : 'false' }}) { open = false }"
                                                class="inline-flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold transition hover:bg-zinc-800/80"
                                                :class="{{ $term->is_active ? 'true' : 'false' }} ? 'pointer-events-none opacity-40 text-emerald-400' : 'text-emerald-400'"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path d="M10 2a8 8 0 1 0 8 8 8 8 0 0 0-8-8m4.1 6.6-4.7 5.4a.8.8 0 0 1-1.2.1L5.8 12a.8.8 0 0 1 1.1-1.1l1.8 1.8 4.1-4.6a.8.8 0 1 1 1.2 1.1" />
                                                </svg>
                                                <span>Set Active</span>
                                            </a>
                                            <a href="#" @click="open = false" class="inline-flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-sky-400 transition hover:bg-zinc-800/80">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path d="M14.7 2.3a2.2 2.2 0 0 1 3 3L7.6 15.5l-3.9.9.9-3.9zM2 18h16v-1.8H2z" />
                                                </svg>
                                                <span>Edit</span>
                                            </a>
                                            <a
                                                href="#"
                                                @click="if (!{{ $term->is_active ? 'true' : 'false' }}) { open = false }"
                                                class="inline-flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold transition hover:bg-zinc-800/80"
                                                :class="{{ $term->is_active ? 'true' : 'false' }} ? 'pointer-events-none opacity-40 text-rose-400' : 'text-rose-400'"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path d="M7 2h6l.8 1.6H17V5H3V3.6h3.2zm-1.2 5h8.4l-.6 9.1A2 2 0 0 1 11.6 18H8.4a2 2 0 0 1-2-1.9zM8.5 9v6m3-6v6" />
                                                </svg>
                                                <span>Delete</span>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-zinc-200 px-6 py-4 dark:border-zinc-800">
                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                    Showing {{ $showingFrom }} to {{ $showingTo }} of {{ $totalTerms }} results
                </p>

                <button
                    type="button"
                    class="inline-flex items-center gap-3 rounded-xl border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200"
                >
                    <span class="text-zinc-500 dark:text-zinc-400">Per page</span>
                    <span>10</span>
                    <svg class="h-4 w-4 text-zinc-500 dark:text-zinc-400" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                        <path d="M2.5 4.5 6 8l3.5-3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </div>
        </section>
    </div>
</x-layouts::app>
