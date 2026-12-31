@php
    $routeName = request()->route()?->getName() ?? '';
    $pageTitles = [
        'system-settings' => 'System Settings',
        'departments' => 'Departments',
        'administrators' => 'Administrators',
        'user-access' => 'User Access',
        'roles' => 'Roles',
        'permissions' => 'Permissions',
        'students' => 'Students',
        'employees' => 'Employees',
        'department-terminal-access' => 'Department Terminal Access',
        'attendance-terminal' => 'Attendance Terminal',
        'attendance-logs' => 'Attendance Logs',
    ];
    $pageTitle = $pageTitles[$routeName] ?? 'Module';
    $isDepartments = $routeName === 'departments';
@endphp

<x-layouts::app :title="__($pageTitle)">
    <style>
        .dept-new-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #0ea5e9;
            color: #fff;
            border: 1px solid #0ea5e9;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1;
            transition: background-color 120ms ease, border-color 120ms ease;
        }

        .dept-new-btn:hover {
            background: #38bdf8;
            border-color: #38bdf8;
        }

        .dept-search {
            width: 152px;
            height: 30px;
            border-radius: 9px;
            border: 1px solid #3f3f46;
            background: #05070e;
            color: #d1d5db;
            padding: 0 12px;
            font-size: 14px;
            outline: none;
        }

        .dept-search::placeholder {
            color: #6b7280;
        }

        .dark .dept-search {
            border-color: #3f3f46;
            background: #05070e;
            color: #e4e4e7;
        }

        .dark .dept-search::placeholder {
            color: #6b7280;
        }

        .dept-header-checkbox,
        .dept-row-checkbox {
            appearance: none;
            width: 20px;
            height: 20px;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            cursor: pointer;
        }

        .dark .dept-header-checkbox,
        .dark .dept-row-checkbox {
            border-color: #3f3f46;
            background: #18181b;
        }

        .dept-header-checkbox:checked,
        .dept-row-checkbox:checked {
            background: #0ea5e9;
            border-color: #0ea5e9;
            box-shadow: inset 0 0 0 3px #ffffff;
        }

        .dark .dept-header-checkbox:checked,
        .dark .dept-row-checkbox:checked {
            box-shadow: inset 0 0 0 3px #18181b;
        }

        .dept-action-dropdown {
            position: relative;
            display: inline-block;
            z-index: 1;
        }

        .dept-action-dropdown[open] {
            z-index: 90;
        }

        td:has(.dept-action-dropdown[open]) {
            position: relative;
            z-index: 70;
        }

        .dept-action-trigger {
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
            outline: none !important;
            box-shadow: none !important;
        }

        .dept-action-trigger::-webkit-details-marker {
            display: none;
        }

        .dept-action-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            z-index: 80;
            width: 160px;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 6px;
            box-shadow: 0 16px 28px rgba(2, 6, 23, 0.12);
        }

        .dept-action-menu.is-floating {
            position: fixed !important;
            right: auto !important;
            top: 0;
            left: 0;
            z-index: 9999 !important;
        }

        .dept-action-dropdown.open-up .dept-action-menu {
            top: auto;
            bottom: calc(100% + 8px);
        }

        .dept-table-wrap {
            overflow-x: auto;
            overflow-y: visible;
        }

        .dark .dept-action-trigger {
            border-color: #3a3b40;
            background: #2b2c30;
            color: #e5e7eb;
        }

        .dark .dept-action-menu {
            border-color: #3a3b40;
            background: #24252a;
            box-shadow: 0 16px 28px rgba(0, 0, 0, 0.5);
        }

        .dept-action-item {
            display: inline-flex;
            width: 100%;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1;
            text-decoration: none;
            border: 0;
            background: transparent;
            border-radius: 8px;
            padding: 8px 10px;
            text-align: left;
            transition: background-color 120ms ease;
            cursor: pointer;
        }

        .dept-action-item:hover {
            background: #f1f5f9;
        }

        .dark .dept-action-item:hover {
            background: #2f3137;
        }

        .dept-action-edit {
            color: #22c7ff;
        }

        .dept-action-delete {
            color: #fb7185;
        }

        .dept-action-icon {
            width: 14px;
            height: 14px;
            min-width: 14px;
            min-height: 14px;
        }

        .dept-columns {
            position: relative;
        }

        .dept-columns-panel {
            position: absolute;
            right: 0;
            top: calc(100% + 10px);
            z-index: 40;
            width: 320px;
            border-radius: 12px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            padding: 14px;
            box-shadow: 0 18px 36px rgba(2, 6, 23, 0.16);
            display: none;
        }

        .dark .dept-columns-panel {
            border-color: #3a3b40;
            background: #17181f;
            box-shadow: 0 18px 36px rgba(0, 0, 0, 0.45);
        }

        .dept-columns-panel.is-open {
            display: block;
        }

        .dept-columns-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .dept-columns-title {
            color: #111827;
            font-size: 16px;
            font-weight: 700;
        }

        .dark .dept-columns-title {
            color: #f3f4f6;
        }

        .dept-columns-reset {
            border: 0;
            background: transparent;
            color: #fb7185;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .dept-columns-list {
            display: grid;
            gap: 10px;
        }

        .dept-columns-item {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #1f2937;
            font-size: 14px;
            font-weight: 600;
        }

        .dark .dept-columns-item {
            color: #e5e7eb;
        }

        .dept-columns-item input {
            width: 18px;
            height: 18px;
            accent-color: #6b7280;
        }

        .dept-columns-apply {
            margin-top: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: #0ea5e9;
            color: #ffffff;
            border: 1px solid #0ea5e9;
            padding: 8px 12px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1;
            cursor: pointer;
        }

        .dept-col-hidden {
            display: none;
        }

        body:has(main.dept-page) {
            overflow: hidden;
        }

        body.dept-dropdown-open {
            overflow: hidden;
        }

        .dept-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 120;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(17, 18, 21, 0.66);
            backdrop-filter: blur(2px);
        }

        .dept-modal-backdrop.is-open {
            display: flex;
        }

        .dept-modal {
            width: min(900px, 100%);
            border-radius: 14px;
            border: 1px solid #343640;
            background: linear-gradient(180deg, #1b1d24 0%, #171922 100%);
            color: #e5e7eb;
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.55);
        }

        .dept-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 22px 24px 10px;
        }

        .dept-modal-title {
            margin: 0;
            font-size: 36px;
            font-weight: 700;
            line-height: 1.05;
            color: #f3f4f6;
        }

        .dept-modal-close {
            border: 0;
            background: transparent;
            color: #9ca3af;
            font-size: 38px;
            line-height: 1;
            cursor: pointer;
            padding: 4px;
        }

        .dept-modal-body {
            padding: 8px 24px 24px;
        }

        .dept-modal-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 18px;
        }

        .dept-modal-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .dept-modal-label {
            font-size: 15px;
            font-weight: 600;
            color: #e5e7eb;
        }

        .dept-modal-label-required {
            color: #fb7185;
            margin-left: 2px;
        }

        .dept-modal-input,
        .dept-modal-select {
            width: 100%;
            height: 42px;
            border-radius: 10px;
            border: 1px solid #3c3f4d;
            background: #2a2d36;
            color: #e5e7eb;
            padding: 0 12px;
            font-size: 16px;
            outline: none;
        }

        .dept-modal-input::placeholder,
        .dept-modal-select::placeholder {
            color: #9ca3af;
        }

        .dept-modal-input:focus,
        .dept-modal-select:focus {
            border-color: #22d3ee;
            box-shadow: 0 0 0 2px rgba(34, 211, 238, 0.16);
        }

        .dept-modal-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 18px;
        }

        .dept-modal-btn {
            border-radius: 10px;
            border: 1px solid #45495a;
            background: #2a2d37;
            color: #f3f4f6;
            padding: 8px 14px;
            font-size: 16px;
            font-weight: 600;
            line-height: 1;
            cursor: pointer;
        }

        .dept-modal-btn-primary {
            border-color: #0ea5e9;
            background: #0ea5e9;
            color: #ffffff;
        }

        .dept-modal-btn:hover {
            background: #323644;
            border-color: #505567;
        }

        .dept-modal-btn-primary:hover {
            background: #22b7ef;
            border-color: #22b7ef;
        }

        :root:not(.dark) .dept-modal {
            border: 1px solid #d4d7df;
            background: linear-gradient(180deg, #ffffff 0%, #f7f8fb 100%);
            color: #111827;
            box-shadow: 0 24px 48px rgba(15, 23, 42, 0.18);
        }

        :root:not(.dark) .dept-modal-title,
        :root:not(.dark) .dept-modal-label {
            color: #111827;
        }

        :root:not(.dark) .dept-modal-close {
            color: #6b7280;
        }

        :root:not(.dark) .dept-modal-input,
        :root:not(.dark) .dept-modal-select {
            border-color: #d1d5db;
            background: #ffffff;
            color: #111827;
        }

        :root:not(.dark) .dept-modal-input::placeholder,
        :root:not(.dark) .dept-modal-select::placeholder {
            color: #6b7280;
        }

        :root:not(.dark) .dept-modal-btn {
            border-color: #d1d5db;
            background: #f3f4f6;
            color: #111827;
        }

        :root:not(.dark) .dept-modal-btn:hover {
            background: #e5e7eb;
            border-color: #cbd5e1;
        }

        :root:not(.dark) .dept-modal-btn-primary {
            border-color: #0ea5e9;
            background: #0ea5e9;
            color: #ffffff;
        }

        @media (max-width: 768px) {
            .dept-modal-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <main class="{{ $isDepartments ? 'dept-page ' : '' }}bg-zinc-50 px-4 py-4 sm:px-6 lg:px-8 dark:bg-zinc-800">
        <div class="mx-auto w-full max-w-[1320px] space-y-5">
            <div class="flex items-center gap-2 text-sm text-zinc-400">
                <span>{{ $pageTitle }}</span>
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M7.22 4.22a.75.75 0 0 1 1.06 0l5.25 5.25a.75.75 0 0 1 0 1.06l-5.25 5.25a.75.75 0 1 1-1.06-1.06L11.94 10 7.22 5.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                </svg>
                <span class="text-zinc-100">List</span>
            </div>

            <div class="flex items-center justify-between gap-4">
                <h1 class="text-4xl font-bold tracking-tight text-zinc-100">{{ $pageTitle }}</h1>
                @if ($isDepartments)
                    <button type="button" class="dept-new-btn" id="openDeptModal">New department</button>
                @endif
            </div>

            @if ($isDepartments)
            <section class="admin-table-panel rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <header class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Departments</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Latest department records in the system</p>
                </header>

                <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
                    <div class="flex items-center justify-end gap-3">
                        <div class="w-[152px]">
                            <input type="text" class="dept-search" placeholder="Search">
                        </div>
                        <div class="dept-columns">
                            <button id="deptColumnsToggle" type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-md text-zinc-500 hover:text-zinc-300" aria-expanded="false" aria-controls="deptColumnsPanel">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M2.5 4.5A1.5 1.5 0 0 1 4 3h1a1.5 1.5 0 1 1 0 3H4a1.5 1.5 0 0 1-1.5-1.5Zm0 5A1.5 1.5 0 0 1 4 8h1a1.5 1.5 0 1 1 0 3H4a1.5 1.5 0 0 1-1.5-1.5Zm1.5 3.5A1.5 1.5 0 0 0 2.5 14.5 1.5 1.5 0 0 0 4 16h1a1.5 1.5 0 0 0 0-3H4ZM9 3a1 1 0 0 0 0 2h7a1 1 0 1 0 0-2H9Zm-1 6a1 1 0 0 1 1-1h7a1 1 0 1 1 0 2H9a1 1 0 0 1-1-1Zm1 4a1 1 0 1 0 0 2h7a1 1 0 1 0 0-2H9Z" />
                                </svg>
                            </button>

                            <div id="deptColumnsPanel" class="dept-columns-panel" role="dialog" aria-label="Columns">
                                <div class="dept-columns-head">
                                    <p class="dept-columns-title">Columns</p>
                                    <button id="deptColumnsReset" type="button" class="dept-columns-reset">Reset</button>
                                </div>

                                <div class="dept-columns-list">
                                    <label class="dept-columns-item"><input type="checkbox" data-col="department" checked> Department</label>
                                    <label class="dept-columns-item"><input type="checkbox" data-col="head" checked> Department Head</label>
                                    <label class="dept-columns-item"><input type="checkbox" data-col="users" checked> Users</label>
                                    <label class="dept-columns-item"><input type="checkbox" data-col="created"> Created at</label>
                                    <label class="dept-columns-item"><input type="checkbox" data-col="updated"> Updated at</label>
                                </div>

                                <button id="deptColumnsApply" type="button" class="dept-columns-apply">Apply columns</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dept-table-wrap" data-responsive-table="scroll" role="region" aria-label="Departments table" tabindex="0">
                    <table class="min-w-full text-sm">
                        <thead class="bg-zinc-100 text-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                            <tr>
                                <th class="w-14 px-4 py-3 text-left">
                                    <input type="checkbox" class="dept-header-checkbox" />
                                </th>
                                <th class="dept-col-department px-4 py-3 text-left text-sm font-semibold">Department</th>
                                <th class="dept-col-head px-4 py-3 text-left text-sm font-semibold">
                                    <span class="inline-flex items-center gap-2">
                                        Department Head
                                        <svg class="h-4 w-4 text-zinc-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                        </svg>
                                    </span>
                                </th>
                                <th class="dept-col-users w-32 px-4 py-3 text-left text-sm font-semibold">
                                    <span class="inline-flex items-center gap-2">
                                        Users
                                        <svg class="h-4 w-4 text-zinc-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                        </svg>
                                    </span>
                                </th>
                                <th class="dept-col-created dept-col-hidden px-4 py-3 text-left text-sm font-semibold">Created at</th>
                                <th class="dept-col-updated dept-col-hidden px-4 py-3 text-left text-sm font-semibold">Updated at</th>
                                <th class="w-52 px-4 py-3 text-left text-sm font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            <tr>
                                <td class="px-4 py-3"><input type="checkbox" class="dept-row-checkbox" /></td>
                                <td class="dept-col-department px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Office of Student Affairs</td>
                                <td class="dept-col-head px-4 py-3 text-zinc-500 dark:text-zinc-400"></td>
                                <td class="dept-col-users px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">0</td>
                                <td class="dept-col-created dept-col-hidden px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="dept-col-updated dept-col-hidden px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="px-4 py-3">
                                    <details class="dept-action-dropdown" name="dept-actions">
                                        <summary class="dept-action-trigger">
                                            <span>Actions</span>
                                            <svg class="h-4 w-4 text-zinc-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                            </svg>
                                        </summary>
                                        <div class="dept-action-menu">
                                            <button type="button" class="dept-action-item dept-action-edit">
                                                <svg class="dept-action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </button>
                                            <button type="button" class="dept-action-item dept-action-delete">
                                                <svg class="dept-action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Delete
                                            </button>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3"><input type="checkbox" class="dept-row-checkbox" /></td>
                                <td class="dept-col-department px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">IT Department</td>
                                <td class="dept-col-head px-4 py-3 text-zinc-500 dark:text-zinc-400"></td>
                                <td class="dept-col-users px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">6</td>
                                <td class="dept-col-created dept-col-hidden px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="dept-col-updated dept-col-hidden px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="px-4 py-3">
                                    <details class="dept-action-dropdown" name="dept-actions">
                                        <summary class="dept-action-trigger">
                                            <span>Actions</span>
                                            <svg class="h-4 w-4 text-zinc-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                            </svg>
                                        </summary>
                                        <div class="dept-action-menu">
                                            <button type="button" class="dept-action-item dept-action-edit">
                                                <svg class="dept-action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </button>
                                            <button type="button" class="dept-action-item dept-action-delete">
                                                <svg class="dept-action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Delete
                                            </button>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3"><input type="checkbox" class="dept-row-checkbox" /></td>
                                <td class="dept-col-department px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Registrar</td>
                                <td class="dept-col-head px-4 py-3 text-zinc-500 dark:text-zinc-400"></td>
                                <td class="dept-col-users px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">1</td>
                                <td class="dept-col-created dept-col-hidden px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="dept-col-updated dept-col-hidden px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="px-4 py-3">
                                    <details class="dept-action-dropdown" name="dept-actions">
                                        <summary class="dept-action-trigger">
                                            <span>Actions</span>
                                            <svg class="h-4 w-4 text-zinc-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                            </svg>
                                        </summary>
                                        <div class="dept-action-menu">
                                            <button type="button" class="dept-action-item dept-action-edit">
                                                <svg class="dept-action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </button>
                                            <button type="button" class="dept-action-item dept-action-delete">
                                                <svg class="dept-action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Delete
                                            </button>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3"><input type="checkbox" class="dept-row-checkbox" /></td>
                                <td class="dept-col-department px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Library</td>
                                <td class="dept-col-head px-4 py-3 text-zinc-500 dark:text-zinc-400"></td>
                                <td class="dept-col-users px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">0</td>
                                <td class="dept-col-created dept-col-hidden px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="dept-col-updated dept-col-hidden px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="px-4 py-3">
                                    <details class="dept-action-dropdown" name="dept-actions">
                                        <summary class="dept-action-trigger">
                                            <span>Actions</span>
                                            <svg class="h-4 w-4 text-zinc-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                            </svg>
                                        </summary>
                                        <div class="dept-action-menu">
                                            <button type="button" class="dept-action-item dept-action-edit">
                                                <svg class="dept-action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </button>
                                            <button type="button" class="dept-action-item dept-action-delete">
                                                <svg class="dept-action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Delete
                                            </button>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3"><input type="checkbox" class="dept-row-checkbox" /></td>
                                <td class="dept-col-department px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Scholarship</td>
                                <td class="dept-col-head px-4 py-3 text-zinc-500 dark:text-zinc-400"></td>
                                <td class="dept-col-users px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">0</td>
                                <td class="dept-col-created dept-col-hidden px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="dept-col-updated dept-col-hidden px-4 py-3 text-zinc-500 dark:text-zinc-400">-</td>
                                <td class="px-4 py-3">
                                    <details class="dept-action-dropdown" name="dept-actions">
                                        <summary class="dept-action-trigger">
                                            <span>Actions</span>
                                            <svg class="h-4 w-4 text-zinc-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                            </svg>
                                        </summary>
                                        <div class="dept-action-menu">
                                            <button type="button" class="dept-action-item dept-action-edit">
                                                <svg class="dept-action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </button>
                                            <button type="button" class="dept-action-item dept-action-delete">
                                                <svg class="dept-action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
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
            @endif
        </div>
    </main>

    @if ($isDepartments)
    <div class="dept-modal-backdrop" id="deptModal" aria-hidden="true">
        <div class="dept-modal" role="dialog" aria-modal="true" aria-labelledby="deptModalTitle">
            <div class="dept-modal-header">
                <h2 class="dept-modal-title" id="deptModalTitle">Create Department</h2>
                <button type="button" class="dept-modal-close" id="closeDeptModal" aria-label="Close modal">&times;</button>
            </div>

            <div class="dept-modal-body">
                <form>
                    <div class="dept-modal-grid">
                        <div class="dept-modal-field">
                            <label class="dept-modal-label" for="departmentName">Department Name<span class="dept-modal-label-required">*</span></label>
                            <input class="dept-modal-input" id="departmentName" type="text" placeholder="">
                        </div>

                        <div class="dept-modal-field">
                            <label class="dept-modal-label" for="departmentHead">Department Head</label>
                            <select class="dept-modal-select" id="departmentHead">
                                <option value="">Select an option</option>
                                <option value="head_1">GRC Department Head One</option>
                                <option value="head_2">Marvin Sy</option>
                            </select>
                        </div>
                    </div>

                    <div class="dept-modal-actions">
                        <button type="button" class="dept-modal-btn dept-modal-btn-primary">Create</button>
                        <button type="button" class="dept-modal-btn">Create &amp; create another</button>
                        <button type="button" class="dept-modal-btn" id="cancelDeptModal">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggle = document.getElementById('deptColumnsToggle');
            const panel = document.getElementById('deptColumnsPanel');
            const reset = document.getElementById('deptColumnsReset');
            const apply = document.getElementById('deptColumnsApply');
            const deptModal = document.getElementById('deptModal');
            const openDeptModal = document.getElementById('openDeptModal');
            const closeDeptModal = document.getElementById('closeDeptModal');
            const cancelDeptModal = document.getElementById('cancelDeptModal');

            if (!toggle || !panel) {
                return;
            }

            const defaultCols = ['department', 'head', 'users'];

            const setColumnVisibility = (name, show) => {
                document.querySelectorAll(`.dept-col-${name}`).forEach((cell) => {
                    cell.classList.toggle('dept-col-hidden', !show);
                });
            };

            const positionActionMenu = (dropdown) => {
                const menu = dropdown.querySelector('.dept-action-menu');
                const trigger = dropdown.querySelector('.dept-action-trigger');

                if (!menu || !trigger) {
                    return;
                }

                menu.classList.add('is-floating');

                const triggerRect = trigger.getBoundingClientRect();
                const menuWidth = menu.offsetWidth || 160;
                const menuHeight = menu.offsetHeight || 120;
                const spaceBelow = window.innerHeight - triggerRect.bottom;
                const openUp = spaceBelow < menuHeight + 12;

                let top = openUp
                    ? triggerRect.top - menuHeight - 8
                    : triggerRect.bottom + 8;

                top = Math.max(8, top);
                const left = Math.max(8, Math.min(triggerRect.right - menuWidth, window.innerWidth - menuWidth - 8));

                dropdown.classList.toggle('open-up', openUp);
                menu.style.top = `${top}px`;
                menu.style.left = `${left}px`;
            };

            const resetActionMenuPosition = (dropdown) => {
                const menu = dropdown.querySelector('.dept-action-menu');
                if (!menu) {
                    return;
                }

                menu.classList.remove('is-floating');
                menu.style.top = '';
                menu.style.left = '';
            };

            const closePanel = () => {
                panel.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('dept-dropdown-open');
            };

            const showDeptModal = () => {
                if (!deptModal) {
                    return;
                }

                deptModal.classList.add('is-open');
                deptModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('dept-dropdown-open');
            };

            const hideDeptModal = () => {
                if (!deptModal) {
                    return;
                }

                deptModal.classList.remove('is-open');
                deptModal.setAttribute('aria-hidden', 'true');
                syncScrollLock();
            };

            const syncScrollLock = () => {
                const hasOpenAction = Array.from(document.querySelectorAll('.dept-action-dropdown[name="dept-actions"]')).some((dropdown) => dropdown.open);
                const isColumnsOpen = panel.classList.contains('is-open');
                document.body.classList.toggle('dept-dropdown-open', hasOpenAction || isColumnsOpen);
            };

            toggle.addEventListener('click', () => {
                const isOpen = panel.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                syncScrollLock();
            });

            openDeptModal?.addEventListener('click', showDeptModal);
            closeDeptModal?.addEventListener('click', hideDeptModal);
            cancelDeptModal?.addEventListener('click', hideDeptModal);

            reset?.addEventListener('click', () => {
                panel.querySelectorAll('input[type="checkbox"][data-col]').forEach((input) => {
                    input.checked = defaultCols.includes(input.dataset.col);
                });
            });

            apply?.addEventListener('click', () => {
                panel.querySelectorAll('input[type="checkbox"][data-col]').forEach((input) => {
                    setColumnVisibility(input.dataset.col, input.checked);
                });
                closePanel();
                syncScrollLock();
            });

            document.addEventListener('toggle', (event) => {
                const dropdown = event.target;

                if (!(dropdown instanceof HTMLDetailsElement) || !dropdown.classList.contains('dept-action-dropdown')) {
                    return;
                }

                if (!dropdown.open) {
                    dropdown.classList.remove('open-up');
                    resetActionMenuPosition(dropdown);
                    syncScrollLock();
                    return;
                }

                document.querySelectorAll('.dept-action-dropdown[name="dept-actions"]').forEach((other) => {
                    if (other !== dropdown) {
                        other.open = false;
                        other.classList.remove('open-up');
                        resetActionMenuPosition(other);
                    }
                });

                requestAnimationFrame(() => {
                    positionActionMenu(dropdown);
                    syncScrollLock();
                });
            }, true);

            document.addEventListener('click', (event) => {
                if (!panel.contains(event.target) && !toggle.contains(event.target)) {
                    closePanel();
                }

                if (deptModal && event.target === deptModal) {
                    hideDeptModal();
                }

                document.querySelectorAll('.dept-action-dropdown[name="dept-actions"]').forEach((dropdown) => {
                    if (!dropdown.contains(event.target)) {
                        dropdown.open = false;
                        dropdown.classList.remove('open-up');
                        resetActionMenuPosition(dropdown);
                    }
                });

                syncScrollLock();
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closePanel();
                    hideDeptModal();

                    document.querySelectorAll('.dept-action-dropdown[name="dept-actions"]').forEach((dropdown) => {
                        dropdown.open = false;
                        dropdown.classList.remove('open-up');
                        resetActionMenuPosition(dropdown);
                    });

                    syncScrollLock();
                }
            });

            window.addEventListener('scroll', () => {
                document.querySelectorAll('.dept-action-dropdown[name="dept-actions"]').forEach((dropdown) => {
                    if (dropdown.open) {
                        positionActionMenu(dropdown);
                    }
                });
            }, true);

            window.addEventListener('resize', () => {
                document.querySelectorAll('.dept-action-dropdown[name="dept-actions"]').forEach((dropdown) => {
                    if (dropdown.open) {
                        positionActionMenu(dropdown);
                    }
                });
            });
        });
    </script>
    @endif
</x-layouts::app>
