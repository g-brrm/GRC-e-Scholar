<x-layouts::app :title="__('Academic Terms')">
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
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(15, 23, 42, 0.38);
            backdrop-filter: blur(2px);
        }

        .term-modal-backdrop.is-open {
            display: flex;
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
            background: rgba(17, 18, 21, 0.66);
        }

        .dark .term-modal {
            border-color: #3a3b40;
            background: linear-gradient(180deg, #2b2c30 0%, #24252a 100%);
            color: #e5e7eb;
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.55);
        }

        .dark .term-modal-title {
            color: #f3f4f6;
        }

        .dark .term-modal-close {
            color: #9ca3af;
        }

        .dark .term-modal-label {
            color: #e5e7eb;
        }

        .dark .term-modal-input,
        .dark .term-modal-select {
            border-color: #4a4c52;
            background: #2e3036;
            color: #e5e7eb;
        }

        .dark .term-modal-input:focus,
        .dark .term-modal-select:focus {
            border-color: #22d3ee;
            box-shadow: 0 0 0 2px rgba(34, 211, 238, 0.16);
        }

        .dark .term-modal-input::placeholder {
            color: #9ca3af;
        }

        .dark .term-modal-toggle {
            background: #4b5563;
        }

        .dark .term-modal-btn {
            border-color: #4a4c52;
            background: #2d2f35;
            color: #f3f4f6;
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

        .action-dropdown {
            position: relative;
            display: inline-block;
        }

        .action-trigger {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 118px;
            height: 32px;
            padding: 0 10px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 14px;
            font-weight: 600;
            line-height: 1;
            cursor: pointer;
            list-style: none;
            transition: border-color 120ms ease;
            outline: none !important;
            box-shadow: none !important;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            -webkit-tap-highlight-color: transparent;
        }

        .action-dropdown[open] .action-trigger {
            border-color: #94a3b8 !important;
            box-shadow: none !important;
        }

        .action-trigger::-webkit-details-marker {
            display: none;
        }

        .action-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            z-index: 30;
            width: 176px;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 6px;
            box-shadow: 0 16px 28px rgba(2, 6, 23, 0.12);
        }

        .action-item {
            display: flex;
            width: 100%;
            align-items: center;
            gap: 6px;
            border-radius: 8px;
            padding: 8px 10px;
            text-align: left;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.1;
            color: #1f2937;
            background: transparent;
            border: 0;
            outline: none !important;
            box-shadow: none !important;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
        }

        .action-item-icon {
            width: 14px !important;
            height: 14px !important;
            min-width: 14px !important;
            min-height: 14px !important;
            flex: 0 0 14px !important;
            display: inline-block;
            vertical-align: middle;
        }

        .action-menu .action-item svg,
        .action-menu .action-item svg * {
            transform: none !important;
        }

        .action-item:hover {
            background: #f1f5f9;
        }

        .action-item.is-active {
            background: transparent;
            color: inherit;
        }

        .action-trigger:focus,
        .action-trigger:focus-visible,
        .action-item:focus,
        .action-item:focus-visible {
            outline: none !important;
            box-shadow: none !important;
        }

        .action-item-edit {
            color: #0284c7;
        }

        .action-item-set {
            color: #059669;
        }

        .action-item-delete {
            color: #e11d48;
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

        .dark .action-trigger {
            border-color: #3a3b40;
            background: #2b2c30;
            color: #e5e7eb;
        }

        .dark .action-dropdown[open] .action-trigger {
            border-color: #4a4c52 !important;
        }

        .dark .action-menu {
            border-color: #3a3b40;
            background: #24252a;
            box-shadow: 0 16px 28px rgba(0, 0, 0, 0.5);
        }

        .dark .action-item {
            color: #cfd3db;
        }

        .dark .action-item:hover {
            background: #2f3137;
        }

        .dark .action-item-edit {
            color: #22c7ff;
        }

        .dark .action-item-set {
            color: #00d18f;
        }

        .dark .action-item-delete {
            color: #fb7185;
        }
    </style>

    <main class="min-h-screen bg-zinc-50 px-4 py-6 sm:px-6 lg:px-8 dark:bg-zinc-800">
        <div class="mx-auto w-full max-w-[1320px] space-y-5">
            <div class="flex items-center gap-2 text-sm text-zinc-400">
                <span>Academic Terms</span>
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                </svg>
                <span class="text-zinc-100">List</span>
            </div>

            <div class="flex items-center justify-between gap-4">
                <h1 class="text-4xl font-bold tracking-tight text-zinc-100">Academic Terms</h1>
                <button
                    type="button"
                    class="new-term-btn"
                    id="openNewTermModal"
                >
                    <span aria-hidden="true" class="mr-2 text-base font-bold leading-none">+</span>
                    New academic term
                </button>
            </div>

            <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Academic Terms</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Latest academic term records in the system</p>
                </header>

                <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                    <div class="ml-auto w-40 rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs text-zinc-500 dark:border-zinc-700 dark:bg-zinc-950">Search</div>
                </div>

                <div class="overflow-x-auto md:overflow-visible">
                    <table class="min-w-full text-sm">
                        <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                            <tr>
                                <th class="px-4 py-3 text-left">Academic Year</th>
                                <th class="px-4 py-3 text-left">Semester</th>
                                <th class="px-4 py-3 text-left">Starts on</th>
                                <th class="px-4 py-3 text-left">Ends on</th>
                                <th class="px-4 py-3 text-left">Active</th>
                                <th class="px-4 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            <tr>
                                <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">2026-2027</td>
                                <td class="px-4 py-3">
                                    <span class="semester-badge inline-flex rounded border px-2 py-1 text-xs font-semibold">1st Semester</span>
                                </td>
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="px-4 py-3">
                                    <span class="active-badge inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold leading-none">
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M7 11.2l4.2-4.2a.5.5 0 0 0-.7-.7L7 9.8 5.5 8.3a.5.5 0 0 0-.7.7z" />
                                        </svg>
                                        <span>Active</span>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <details class="action-dropdown" name="term-actions">
                                        <summary class="action-trigger">
                                            <span>Actions</span>
                                            <svg class="h-4 w-4 transition group-open:rotate-180" style="color:#9ca3af;" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                            </svg>
                                        </summary>

                                        <div class="action-menu">
                                            <button class="action-item action-item-edit">
                                                <svg class="action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </button>
                                        </div>
                                    </details>
                                </td>
                            </tr>

                            <tr>
                                <td class="px-4 py-3 font-semibold text-zinc-900 dark:text-zinc-100">2025-2026</td>
                                <td class="px-4 py-3">
                                    <span class="semester-badge inline-flex rounded border px-2 py-1 text-xs font-semibold">2nd Semester</span>
                                </td>
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="px-4 py-3">
                                    <span class="inactive-badge inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold leading-none">
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 5.354a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z" />
                                        </svg>
                                        <span>Inactive</span>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <details class="action-dropdown" name="term-actions">
                                        <summary class="action-trigger">
                                            <span>Actions</span>
                                            <svg class="h-4 w-4 transition group-open:rotate-180" style="color:#9ca3af;" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                            </svg>
                                        </summary>

                                        <div class="action-menu">
                                            <button class="action-item action-item-set">
                                                <svg class="action-item-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.53-9.47a.75.75 0 0 0-1.06-1.06L9 10.94 7.53 9.47a.75.75 0 1 0-1.06 1.06l2 2a.75.75 0 0 0 1.06 0l4-4Z" clip-rule="evenodd" />
                                                </svg>
                                                Set Active
                                            </button>
                                            <button class="action-item action-item-edit">
                                                <svg class="action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </button>
                                            <button class="action-item action-item-delete">
                                                <svg class="action-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Delete
                                            </button>
                                        </div>
                                    </details>
                                </td>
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
    </main>

    <div class="term-modal-backdrop" id="newTermModal" aria-hidden="true">
        <div class="term-modal" role="dialog" aria-modal="true" aria-labelledby="newTermModalTitle">
            <div class="term-modal-header">
                <h2 class="term-modal-title" id="newTermModalTitle">Create Academic Term</h2>
                <button type="button" class="term-modal-close" id="closeNewTermModal" aria-label="Close modal">&times;</button>
            </div>

            <div class="term-modal-body">
                <form>
                    <div class="term-modal-grid">
                        <div class="term-modal-field">
                            <label class="term-modal-label" for="academicYearStart">Academic Year Start<span class="term-modal-label-required">*</span></label>
                            <input class="term-modal-input" id="academicYearStart" type="number" placeholder="2025">
                        </div>

                        <div class="term-modal-field">
                            <label class="term-modal-label" for="academicYearEnd">Academic Year End<span class="term-modal-label-required">*</span></label>
                            <input class="term-modal-input" id="academicYearEnd" type="number" placeholder="2026">
                        </div>

                        <div class="term-modal-field">
                            <label class="term-modal-label" for="semester">Semester<span class="term-modal-label-required">*</span></label>
                            <select class="term-modal-select" id="semester">
                                <option value="">Select an option</option>
                                <option value="1st">1st Semester</option>
                                <option value="2nd">2nd Semester</option>
                            </select>
                        </div>

                        <div class="term-modal-field">
                            <label class="term-modal-label" for="startsOn">Starts On</label>
                            <input class="term-modal-input" id="startsOn" type="text" placeholder="mm/dd/yyyy">
                        </div>

                        <div class="term-modal-field">
                            <label class="term-modal-label" for="endsOn">Ends On</label>
                            <input class="term-modal-input" id="endsOn" type="text" placeholder="mm/dd/yyyy">
                        </div>

                        <div class="term-modal-field">
                            <label class="term-modal-label">&nbsp;</label>
                            <div class="term-modal-toggle-row">
                                <input class="term-modal-toggle" id="isActiveTerm" type="checkbox">
                                <label class="term-modal-label" for="isActiveTerm">Set as Active Term</label>
                            </div>
                        </div>
                    </div>

                    <div class="term-modal-actions">
                        <button type="button" class="term-modal-btn term-modal-btn-primary">Create</button>
                        <button type="button" class="term-modal-btn">Create &amp; create another</button>
                        <button type="button" class="term-modal-btn" id="cancelNewTermModal">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const newTermModal = document.getElementById('newTermModal');
            const openNewTermModal = document.getElementById('openNewTermModal');
            const closeNewTermModal = document.getElementById('closeNewTermModal');
            const cancelNewTermModal = document.getElementById('cancelNewTermModal');

            const showNewTermModal = () => {
                if (!newTermModal) {
                    return;
                }

                newTermModal.classList.add('is-open');
                newTermModal.setAttribute('aria-hidden', 'false');
            };

            const hideNewTermModal = () => {
                if (!newTermModal) {
                    return;
                }

                newTermModal.classList.remove('is-open');
                newTermModal.setAttribute('aria-hidden', 'true');
            };

            document.addEventListener('toggle', (event) => {
                const dropdown = event.target;

                if (!(dropdown instanceof HTMLDetailsElement) || !dropdown.classList.contains('action-dropdown')) {
                    return;
                }

                if (!dropdown.open) {
                    return;
                }

                document.querySelectorAll('.action-dropdown[name="term-actions"]').forEach((other) => {
                    if (other !== dropdown) {
                        other.open = false;
                    }
                });
            }, true);

            openNewTermModal?.addEventListener('click', showNewTermModal);
            closeNewTermModal?.addEventListener('click', hideNewTermModal);
            cancelNewTermModal?.addEventListener('click', hideNewTermModal);

            document.addEventListener('click', (event) => {
                document.querySelectorAll('.action-dropdown[name="term-actions"]').forEach((dropdown) => {
                    if (!dropdown.contains(event.target)) {
                        dropdown.open = false;
                    }
                });

                if (newTermModal && event.target === newTermModal) {
                    hideNewTermModal();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    hideNewTermModal();
                }
            });
        });
    </script>
</x-layouts::app>
