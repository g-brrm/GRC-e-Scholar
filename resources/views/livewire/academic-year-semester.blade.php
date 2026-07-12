<div
    x-data="{
        showTermModal: $wire.entangle('showTermModal'),
        showDeleteTermModal: $wire.entangle('showDeleteTermModal'),
        closeOpenActionMenus() {
            document.querySelectorAll('details.table-action-dropdown[open]').forEach((dropdown) => {
                dropdown.removeAttribute('open');
            });
        },
    }"
>
    <style>
        .new-term-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #0ea5e9 !important;
            color: #ffffff !important;
            border: 1px solid #0ea5e9 !important;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1;
            box-shadow: 0 1px 2px rgba(2, 6, 23, 0.12);
            transition: background-color 120ms ease, border-color 120ms ease;
        }

        .new-term-btn:hover {
            background: #38bdf8 !important;
            border-color: #38bdf8 !important;
        }

        .new-term-btn:focus,
        .new-term-btn:focus-visible {
            outline: none;
            box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.35);
        }

        .term-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 60;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(15, 23, 42, 0.38);
            backdrop-filter: blur(2px);
        }

        .term-modal {
            width: min(900px, 100%);
            border-radius: 16px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
            box-shadow: 0 24px 48px rgba(15, 23, 42, 0.18);
        }

        .term-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 24px 10px;
        }

        .term-modal-title {
            margin: 0;
            font-size: 31px;
            font-weight: 700;
            line-height: 1.1;
            color: #111827;
        }

        .term-modal-close {
            border: 0;
            background: transparent;
            color: #6b7280;
            font-size: 22px;
            line-height: 1;
            cursor: pointer;
            padding: 4px;
        }

        .term-modal-body {
            padding: 10px 24px 24px;
        }

        .term-modal-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 18px;
        }

        .term-modal-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .term-modal-label {
            font-size: 14px;
            font-weight: 600;
            color: #111827;
        }

        .term-modal-label-required {
            color: #fb7185;
            margin-left: 2px;
        }

        .term-modal-input,
        .term-modal-select {
            width: 100%;
            height: 38px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
            padding: 0 12px;
            font-size: 15px;
            outline: none;
        }

        .term-modal-input:focus,
        .term-modal-select:focus {
            border-color: #0ea5e9;
            box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.18);
        }

        .term-modal-input::placeholder {
            color: #6b7280;
        }

        .term-modal-toggle-row {
            display: flex;
            align-items: center;
            gap: 10px;
            height: 38px;
        }

        .term-modal-toggle {
            position: relative;
            width: 44px;
            height: 24px;
            appearance: none;
            border-radius: 999px;
            background: #9ca3af;
            cursor: pointer;
            outline: none;
            transition: background-color 150ms ease;
        }

        .term-modal-toggle::before {
            content: '';
            position: absolute;
            top: 3px;
            left: 3px;
            width: 18px;
            height: 18px;
            border-radius: 999px;
            background: #ffffff;
            transition: transform 150ms ease;
        }

        .term-modal-toggle:checked {
            background: #0ea5e9;
        }

        .term-modal-toggle:checked::before {
            transform: translateX(20px);
        }

        .term-modal-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 18px;
            flex-wrap: wrap;
        }

        .term-modal-btn {
            border-radius: 10px;
            border: 1px solid #d1d5db;
            background: #f8fafc;
            color: #1f2937;
            padding: 8px 14px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1;
            cursor: pointer;
        }

        .term-modal-btn-primary {
            border-color: #0ea5e9;
            background: #0ea5e9;
            color: #ffffff;
        }

        .dark .term-modal-backdrop {
            background: rgba(9, 9, 11, 0.72);
        }

        .dark .term-modal {
            border-color: #3f3f46;
            background: #18181b;
            color: #f4f4f5;
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.6);
        }

        .dark .term-modal-title {
            color: #f4f4f5;
        }

        .dark .term-modal-close {
            color: #a1a1aa;
        }

        .dark .term-modal-close:hover {
            color: #fafafa;
        }

        .dark .term-modal-label {
            color: #e4e4e7;
        }

        .dark .term-modal-input,
        .dark .term-modal-select {
            border-color: #3f3f46;
            background: #09090b;
            color: #f4f4f5;
        }

        .dark .term-modal-input:focus,
        .dark .term-modal-select:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.22);
        }

        .dark .term-modal-input::placeholder {
            color: #71717a;
        }

        .dark .term-modal-toggle {
            background: #52525b;
        }

        .dark .term-modal-btn {
            border-color: #3f3f46;
            background: #27272a;
            color: #f4f4f5;
        }

        .dark .term-modal-btn:hover {
            background: #3f3f46;
        }

        .semester-badge {
            border: 1px solid rgba(56, 189, 248, 0.45);
            background-color: rgba(56, 189, 248, 0.14);
            color: #0369a1;
        }

        .active-badge {
            background-color: #dcfce7;
            color: #166534;
        }

        .inactive-badge {
            background-color: #ffe4e6;
            color: #9f1239;
        }

        .dark .semester-badge {
            color: #7dd3fc;
        }

        .dark .active-badge {
            background-color: #0f2f25;
            color: #4ade80;
        }

        .dark .inactive-badge {
            background-color: #4f1026;
            color: #fb7185;
        }

    </style>

    <div class="space-y-6">

            <div class="flex items-center gap-2 text-sm text-zinc-400">
                <span>Academic Terms</span>
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                </svg>
                <span class="text-zinc-900 dark:text-zinc-100">List</span>
            </div>

            <div class="flex items-center justify-between gap-4">
                <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Academic Terms</h1>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-400"
                    x-on:click="showTermModal = true; closeOpenActionMenus()"
                    wire:click="openCreateModal"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 2v3M16 2v3M4 9h16" />
                        <rect x="4" y="5" width="16" height="17" rx="2" ry="2" stroke-width="2" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 13v6M9 16h6" />
                    </svg>
                    New academic term
                </button>
            </div>

            @error('term')
                <div class="rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">
                    {{ $message }}
                </div>
            @enderror

            <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Academic Terms</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Latest academic term records in the system</p>
                </header>

                <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        class="block w-full max-w-md rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm text-zinc-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        placeholder="Search"
                    >
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                            <tr>
                                <th class="px-4 py-3 text-left">Academic Year</th>
                                <th class="px-4 py-3 text-left">Semester</th>
                                <th class="hidden px-4 py-3 text-left md:table-cell">Starts on</th>
                                <th class="hidden px-4 py-3 text-left md:table-cell">Ends on</th>
                                <th class="px-4 py-3 text-left">Active</th>
                                <th class="px-4 py-3 text-center uppercase tracking-wide">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @forelse ($terms as $term)
                                <tr wire:key="term-row-{{ $term->id }}">
                                    <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">{{ $term->academic_year_start }}-{{ $term->academic_year_end }}</td>
                                    <td class="px-4 py-3">
                                        <span class="semester-badge inline-flex rounded border px-2 py-1 text-xs font-semibold">{{ $term->semester }}</span>
                                    </td>
                                    <td class="hidden px-4 py-3 text-zinc-500 dark:text-zinc-400 md:table-cell">{{ $term->starts_on?->format('M d, Y') ?? '-' }}</td>
                                    <td class="hidden px-4 py-3 text-zinc-500 dark:text-zinc-400 md:table-cell">{{ $term->ends_on?->format('M d, Y') ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($term->is_active)
                                            <span class="active-badge inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold leading-none">
                                                <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                                </svg>
                                                <span>Active</span>
                                            </span>
                                        @else
                                            <span class="inactive-badge inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold leading-none">
                                                <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                                </svg>
                                                <span>Inactive</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <details class="table-action-dropdown" name="term-actions">
                                            <summary class="table-action-trigger">
                                                <span>Actions</span>
                                                <svg class="table-action-trigger-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                                </svg>
                                            </summary>

                                            <div class="table-action-menu">
                                                @if (! $term->is_active)
                                                    <button type="button" class="table-action-item table-action-item-success" wire:click="setActiveTerm({{ $term->id }})">
                                                        <svg class="table-action-item-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.53-9.47a.75.75 0 0 0-1.06-1.06L9 10.94 7.53 9.47a.75.75 0 1 0-1.06 1.06l2 2a.75.75 0 0 0 1.06 0l4-4Z" clip-rule="evenodd" />
                                                        </svg>
                                                        Set Active
                                                    </button>
                                                @endif
                                                <button
                                                    type="button"
                                                    class="table-action-item table-action-item-info" wire:click="openEditModal({{ $term->id }})"
                                                    x-on:click="showTermModal = true; closeOpenActionMenus()"
                                                >
                                                    <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    Edit
                                                </button>
                                                @if (! $term->is_active)
                                                    <button type="button" class="table-action-item table-action-item-danger" x-on:click="showDeleteTermModal = true; closeOpenActionMenus()" wire:click.stop.prevent="confirmDeleteTerm({{ $term->id }})">
                                                        <svg class="table-action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                        Delete
                                                    </button>
                                                @endif
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                        No academic terms found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
                    {{ $terms->onEachSide(1)->links() }}
                </div>
            </section>
    </div>

    <div x-show="showTermModal" x-cloak class="fixed inset-0 z-50 bg-zinc-950/55 px-3 py-4 sm:px-4 sm:py-6" aria-hidden="false">
        <div class="mx-auto flex min-h-full w-full max-w-3xl items-center">
            <div class="w-full rounded-2xl border border-zinc-300 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900" role="dialog" aria-modal="true" aria-labelledby="newTermModalTitle">
                <div class="flex items-center justify-between border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-zinc-100" id="newTermModalTitle">{{ $isEditing ? 'Edit Academic Term' : 'Create Academic Term' }}</h2>
                    <button type="button" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100" x-on:click="showTermModal = false" wire:click="closeTermModal" aria-label="Close modal">&times;</button>
                </div>

                <form wire:submit.prevent="saveTerm" class="space-y-4 px-5 py-4 sm:px-6">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200" for="academicYearStart">Academic Year Start<span class="text-rose-500">*</span></label>
                            <input id="academicYearStart" type="number" placeholder="2025" wire:model.defer="academicYearStart" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('academicYearStart') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200" for="academicYearEnd">Academic Year End<span class="text-rose-500">*</span></label>
                            <input id="academicYearEnd" type="number" placeholder="2026" wire:model.defer="academicYearEnd" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('academicYearEnd') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="relative">
                            <x-form-dropdown
                                label="Semester *"
                                model="semester"
                                :value="$semester"
                                :options="[
                                    '' => 'Select an option',
                                    '1st Semester' => '1st Semester',
                                    '2nd Semester' => '2nd Semester',
                                    'Summer' => 'Summer',
                                ]"
                            />
                            @error('semester') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200" for="startsOn">Starts On</label>
                            <input id="startsOn" type="date" wire:model.defer="startsOn" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('startsOn') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200" for="endsOn">Ends On</label>
                            <input id="endsOn" type="date" wire:model.defer="endsOn" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('endsOn') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex items-end">
                            <label class="inline-flex items-center gap-3 text-sm font-semibold text-zinc-700 dark:text-zinc-200" for="isActiveTerm">
                                <input id="isActiveTerm" type="checkbox" wire:model.defer="setAsActive" class="h-4 w-4 rounded border-zinc-300 text-sky-500 focus:ring-sky-500">
                                <span>Set as Active Term</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-zinc-200 px-5 py-4 dark:border-zinc-700 sm:px-6">
                        <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showTermModal = false" wire:click="closeTermModal">Cancel</button>
                        @if (! $isEditing)
                            <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" wire:click="saveTerm(true)">Create &amp; create another</button>
                        @endif
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-400">
                            @if ($isEditing)
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 20h9" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5Z" />
                                </svg>
                            @else
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14" />
                                </svg>
                            @endif
                            <span>{{ $isEditing ? 'Update' : 'Create' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div x-show="showDeleteTermModal" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center bg-zinc-950/60 px-4">
        <div class="w-full max-w-md rounded-2xl border border-zinc-300 bg-white p-5 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Delete Academic Term</h3>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Are you sure you want to delete this academic term?</p>
            <div class="mt-4 flex items-center justify-end gap-2">
                <button type="button" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200" x-on:click="showDeleteTermModal = false" wire:click="cancelDeleteTerm">Cancel</button>
                <button type="button" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" wire:click="proceedDeleteTerm">Delete</button>
            </div>
        </div>
    </div>
</div>






