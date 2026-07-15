<div
    x-data="{
        showRecordModal: $wire.entangle('showRecordModal'),
        showHistoryModal: $wire.entangle('showHistoryModal'),
        selectedUserId: $wire.entangle('selectedUserId'),
    }"
    class="space-y-6"
>
    <style>
        .ca-filters {
            display: flex !important;
            flex-direction: column !important;
            gap: 12px !important;
        }

        .ca-filter-search {
            width: 100% !important;
            height: 40px !important;
        }

        @media (min-width: 768px) {
            .ca-filters {
                flex-direction: row !important;
                align-items: center !important;
            }

            .ca-filter-search {
                flex: 1 1 auto !important;
                min-width: 280px !important;
            }
        }

        .ca-badge {
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            border-radius: 6px !important;
            padding: 2px 8px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            line-height: 1.1 !important;
        }

        .ca-badge-verified {
            background: #0f2f25 !important;
            color: #4ade80 !important;
        }

        .ca-badge-unverified {
            background: #3b2f0a !important;
            color: #facc15 !important;
        }

        :root:not(.dark) .ca-badge-verified {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .ca-badge-unverified {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }

        .ca-student-card {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            width: 100% !important;
            padding: 12px 16px !important;
            border-radius: 10px !important;
            font-size: 14px !important;
            text-align: left !important;
            transition: background 0.15s !important;
            cursor: pointer !important;
            border: 1px solid transparent !important;
        }

        .ca-student-card:hover {
            background: rgba(56, 189, 248, 0.06) !important;
            border-color: rgba(56, 189, 248, 0.2) !important;
        }

        .ca-student-card.is-selected {
            background: rgba(56, 189, 248, 0.1) !important;
            border-color: rgba(56, 189, 248, 0.35) !important;
        }

        .ca-count-ring {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            min-width: 40px !important;
            height: 28px !important;
            border-radius: 14px !important;
            padding: 0 8px !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            line-height: 1 !important;
        }

        .ca-count-ring.complete {
            background: rgba(74, 222, 128, 0.15) !important;
            color: #4ade80 !important;
        }

        .ca-count-ring.incomplete {
            background: rgba(250, 204, 21, 0.15) !important;
            color: #facc15 !important;
        }

        :root:not(.dark) .ca-count-ring.complete {
            background: #dcfce7 !important;
            color: #166534 !important;
        }

        :root:not(.dark) .ca-count-ring.incomplete {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }

        .ca-panel {
            border-radius: 16px !important;
            border: 1px solid rgb(228 228 231 / 1) !important;
            background: white !important;
            overflow: hidden !important;
        }

        :root.dark .ca-panel {
            border-color: rgb(63 63 70 / 1) !important;
            background: rgb(24 24 27 / 1) !important;
        }

        .ca-panel-header {
            border-bottom: 1px solid rgb(228 228 231 / 1) !important;
            padding: 16px 20px !important;
        }

        :root.dark .ca-panel-header {
            border-color: rgb(63 63 70 / 1) !important;
        }

        .ca-panel-body {
            padding: 16px 20px !important;
        }
    </style>

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Admin</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span>Caregroup</span>
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
        <span class="text-zinc-900 dark:text-zinc-100">Attendance</span>
    </div>

    {{-- Page Header --}}
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Caregroup Attendance</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $currentTerm?->label ?? 'No active term' }}
            </p>
        </div>
    </div>

    {{-- Search --}}
    <section class="ca-panel">
        <div class="ca-panel-header">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Students</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">View and manage caregroup attendance records.</p>
        </div>

        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <div class="ca-filters">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search student name, code, email"
                    class="ca-filter-search h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm text-zinc-800 md:flex-1 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                >
            </div>
        </div>

        {{-- Two-panel layout --}}
        <div class="flex flex-col gap-6 p-5 lg:flex-row">
            {{-- Left Panel: Student List --}}
            <div class="w-full lg:w-1/2 xl:w-2/5">
                <div class="space-y-2">
                    @forelse ($studentAttendanceData as $data)
                        @php $student = $data['student']; @endphp
                        <button
                            type="button"
                            wire:key="student-{{ $student->id }}"
                            wire:click="selectStudent({{ $student->id }})"
                            class="ca-student-card {{ $student->id === $selectedUserId ? 'is-selected' : '' }}"
                        >
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-sky-500/10 text-sm font-bold text-sky-600 dark:text-sky-400">
                                    {{ $student->initials() }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                        {{ $student->name }}
                                    </div>
                                    <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $student->department?->name ?? 'No Department' }}
                                    </div>
                                </div>
                            </div>
                            <div class="shrink-0">
                                <span class="ca-count-ring {{ $data['attended'] >= 8 ? 'complete' : 'incomplete' }}">
                                    {{ $data['attended'] }}/8
                                </span>
                            </div>
                        </button>
                    @empty
                        <div class="py-12 text-center">
                            <svg class="mx-auto size-12 text-zinc-300 dark:text-zinc-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                            <p class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">No students found.</p>
                        </div>
                    @endforelse
                </div>

                <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    {{ $students->links() }}
                </div>
            </div>

            {{-- Right Panel: Selected Student Details --}}
            <div class="w-full lg:w-1/2 xl:w-3/5">
                @if ($selectedUserId !== null && $selectedStudent)
                    <div class="space-y-4">
                        {{-- Student header --}}
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-sky-500/10 text-base font-bold text-sky-600 dark:text-sky-400">
                                    {{ $selectedStudent->initials() }}
                                </div>
                                <div>
                                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                                        {{ $selectedStudent->name }}
                                    </h3>
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ $selectedStudent->department?->name ?? 'No Department' }} &middot; {{ $selectedStudent->user_code ?? 'No Code' }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="openRecordModal({{ $selectedUserId }})"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-emerald-500"
                                >
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    <span>Record Meeting</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="clearSelection"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-300 px-3 py-2 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-800"
                                >
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                    </svg>
                                    <span>Close</span>
                                </button>
                            </div>
                        </div>

                        {{-- Attendance records table --}}
                        <div class="ca-panel">
                            <div class="ca-panel-header">
                                <h4 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                    Attendance Records
                                </h4>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                                        <tr>
                                            <th class="px-4 py-3 text-left">Meeting Date</th>
                                            <th class="px-4 py-3 text-center">Attended</th>
                                            <th class="px-4 py-3 text-center">Verified</th>
                                            <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                                        @forelse ($studentRecords as $record)
                                            <tr wire:key="record-{{ $record['id'] }}">
                                                <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">
                                                    {{ \Carbon\Carbon::parse($record['meeting_date'])->format('M d, Y') }}
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    @if ($record['attended'])
                                                        <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400">
                                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                                            </svg>
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 text-rose-500 dark:text-rose-400">
                                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                                            </svg>
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    @if ($record['verified_at'])
                                                        <span class="ca-badge ca-badge-verified">
                                                            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                                            </svg>
                                                            <span>Verified</span>
                                                        </span>
                                                    @else
                                                        <span class="ca-badge ca-badge-unverified">
                                                            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                            </svg>
                                                            <span>Unverified</span>
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    @unless ($record['verified_at'])
                                                        <button
                                                            type="button"
                                                            wire:click="verifyAttendance({{ $record['id'] }})"
                                                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-500/10 px-2.5 py-1.5 text-xs font-semibold text-emerald-600 transition hover:bg-emerald-500/20 dark:text-emerald-400 dark:hover:bg-emerald-500/20"
                                                        >
                                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                                            </svg>
                                                            <span>Verify</span>
                                                        </button>
                                                    @else
                                                        <span class="text-xs text-zinc-400">--</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="px-4 py-12 text-center">
                                                    <svg class="mx-auto size-10 text-zinc-300 dark:text-zinc-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                                    </svg>
                                                    <p class="mt-3 text-sm font-medium text-zinc-500 dark:text-zinc-400">No attendance records yet.</p>
                                                    <p class="mt-1 text-xs text-zinc-400 dark:text-zinc-500">
                                                        Click "Record Meeting" to add the first entry.
                                                    </p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @else
                    {{-- Empty state for right panel --}}
                    <div class="flex h-full min-h-[300px] items-center justify-center rounded-2xl border border-dashed border-zinc-300 bg-zinc-50/50 dark:border-zinc-700 dark:bg-zinc-900/50">
                        <div class="px-6 py-12 text-center">
                            <svg class="mx-auto size-14 text-zinc-300 dark:text-zinc-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                            </svg>
                            <h3 class="mt-4 text-base font-semibold text-zinc-700 dark:text-zinc-300">Select a Student</h3>
                            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400 max-w-xs mx-auto">
                                Choose a student from the left panel to view and manage their caregroup attendance records.
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Record Meeting Modal --}}
    <div x-show="showRecordModal" x-cloak class="fixed inset-0 z-50 bg-zinc-950/55 px-3 py-4 sm:px-4 sm:py-6">
        <div class="mx-auto flex min-h-full w-full max-w-lg items-center">
            <div class="w-full rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                        Record Meeting
                    </h3>
                    <button
                        type="button"
                        class="text-2xl leading-none text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100"
                        x-on:click="showRecordModal = false"
                        wire:click="$set('showRecordModal', false)"
                    >
                        &times;
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="space-y-5 px-5 py-4 sm:px-6">
                    {{-- Meeting Date --}}
                    <div>
                        <label for="meetingDate" class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            Meeting Date <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="meetingDate"
                            type="date"
                            wire:model="meetingDate"
                            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        >
                        @error('meetingDate')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Attended Toggle --}}
                    <div>
                        <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            Status
                        </label>
                        <div class="mt-2 flex items-center gap-3">
                            <button
                                type="button"
                                wire:click="$set('attended', true)"
                                class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $attended ? 'bg-emerald-600 text-white' : 'border border-zinc-300 text-zinc-600 dark:border-zinc-700 dark:text-zinc-400' }}"
                            >
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>Attended</span>
                            </button>
                            <button
                                type="button"
                                wire:click="$set('attended', false)"
                                class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ ! $attended ? 'bg-rose-600 text-white' : 'border border-zinc-300 text-zinc-600 dark:border-zinc-700 dark:text-zinc-400' }}"
                            >
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                                <span>Absent</span>
                            </button>
                        </div>
                        @error('attended')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-end gap-2 border-t border-zinc-200 px-5 py-4 dark:border-zinc-700 sm:px-6">
                    <button
                        type="button"
                        class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200"
                        x-on:click="showRecordModal = false"
                        wire:click="$set('showRecordModal', false)"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="saveRecord"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-500"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        <span>Save</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
