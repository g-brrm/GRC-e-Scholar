<div
    x-data="{
        showTermModal: $wire.entangle('showTermModal'),
        showDeleteTermModal: $wire.entangle('showDeleteTermModal'),
    }"
    class="flex w-full flex-1 flex-col gap-4 rounded-xl"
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

    <div>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>Super Admin</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>Academic Year &amp; Semester</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="mt-4 flex items-center gap-3">
            <div class="neu-content-icon flex size-10 items-center justify-center rounded-lg">
                <flux:icon name="calendar-days" class="size-5" />
            </div>
            <flux:heading size="xl">Academic Year &amp; Semester</flux:heading>
        </div>
        <flux:text class="mt-2 max-w-3xl">Manage academic year, semester, schedule, and active-term settings.</flux:text>
    </div>

    <div class="flex flex-wrap items-center gap-2 border-b border-zinc-200 pb-3 dark:border-zinc-800">
        <flux:button type="button" size="sm" :variant="$activeTab === 'terms' ? 'primary' : 'filled'" icon="calendar" wire:click="setActiveTab('terms')">Academic Terms</flux:button>
        @if (auth()->user()?->hasEffectivePermission('renewal.window.manage'))
            <flux:button type="button" size="sm" :variant="$activeTab === 'updating-periods' ? 'primary' : 'filled'" icon="arrow-path" wire:click="setActiveTab('updating-periods')">Updating Periods &amp; Rules</flux:button>
            <flux:button type="button" size="sm" :variant="$activeTab === 'renewal-windows' ? 'primary' : 'filled'" icon="document-check" wire:click="setActiveTab('renewal-windows')">Renewal Windows</flux:button>
        @endif
    </div>

    @if ($activeTab === 'terms')
    <div class="admin-page">
        <div class="admin-header">
            <div>
                <flux:heading>Academic Terms</flux:heading>
                <flux:subheading>Latest academic term records in the system</flux:subheading>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search academic terms..."
                    size="sm"
                    class="w-full sm:w-64"
                    aria-label="Search academic terms"
                />
                <flux:button
                    type="button"
                    size="sm"
                    variant="primary"
                    icon="plus"
                    x-on:click="showTermModal = true"
                    wire:click="openCreateModal"
                    class="w-full shrink-0 justify-center sm:w-auto"
                >
                    New academic term
                </flux:button>
            </div>
        </div>

        <flux:separator class="mb-6" />

        @error('term')
            <div class="rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300">
                {{ $message }}
            </div>
        @enderror

        <div class="admin-card admin-table-panel mt-4">
            <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                        <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select inactive terms on this page">
                        Select page
                    </label>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedTermIds) }} selected</span>
                </div>
                <x-bulk-action-menu
                    :selected-count="count($selectedTermIds)"
                    selected-label="academic terms"
                    single-selection-message="Select at least one more academic term to open bulk actions."
                >
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="trash"
                        class="w-full cursor-pointer text-rose-600"
                        wire:click="confirmDeleteSelectedTerms"
                    >
                        Delete selected
                    </flux:menu.item>
                </x-bulk-action-menu>
            </div>
            <div class="overflow-x-auto scrollbar-hide">
                <flux:table class="min-w-[650px] sm:min-w-0">
                    <flux:table.columns>
                        <flux:table.column class="w-10"></flux:table.column>
                        <flux:table.column>Academic Year</flux:table.column>
                        <flux:table.column>Semester</flux:table.column>
                        <flux:table.column>Starts on</flux:table.column>
                        <flux:table.column>Ends on</flux:table.column>
                        <flux:table.column>Active</flux:table.column>
                        <flux:table.column>Actions</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($terms as $term)
                            <flux:table.row wire:key="term-row-{{ $term->id }}">
                                <flux:table.cell>
                                    <input
                                        type="checkbox"
                                        value="{{ $term->id }}"
                                        wire:model.live="selectedTermIds"
                                        @disabled((bool) $term->is_active)
                                        aria-label="Select {{ $term->label }}"
                                        class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 disabled:opacity-40 dark:border-zinc-700 dark:bg-zinc-950"
                                    >
                                </flux:table.cell>
                                <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $term->academic_year_start }}-{{ $term->academic_year_end }}</flux:table.cell>
                                <flux:table.cell>
                                    <span class="grc-tag semester-badge inline-flex rounded border px-2 py-1 text-xs font-semibold">{{ $term->semester }}</span>
                                </flux:table.cell>
                                <flux:table.cell>{{ $term->starts_on?->format('M d, Y') ?? '-' }}</flux:table.cell>
                                <flux:table.cell>{{ $term->ends_on?->format('M d, Y') ?? '-' }}</flux:table.cell>
                                <flux:table.cell>
                                    @if ($term->is_active)
                                        <span class="grc-tag active-badge inline-flex rounded px-2 py-1 text-xs font-semibold leading-none">Active</span>
                                    @elseif ($term->ends_on?->isBefore(today()))
                                        <span class="grc-tag inactive-badge inline-flex rounded px-2 py-1 text-xs font-semibold leading-none">Expired</span>
                                    @else
                                        <span class="grc-tag inactive-badge inline-flex rounded px-2 py-1 text-xs font-semibold leading-none">Inactive</span>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell data-col="actions">
                                    <flux:dropdown position="bottom">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                            @if (! $term->is_active)
                                                @if ($term->ends_on?->isBefore(today()))
                                                    <flux:menu.item icon="x-circle" disabled>Expired — extend end date first</flux:menu.item>
                                                @else
                                                    <flux:menu.item wire:click="confirmActivateTerm({{ $term->id }})" icon="check-circle">Set Active</flux:menu.item>
                                                @endif
                                            @endif
                                            <flux:menu.item
                                                wire:click="openEditModal({{ $term->id }})"
                                                x-on:click="showTermModal = true"
                                                icon="pencil-square"
                                            >Edit</flux:menu.item>
                                            @if (! $term->is_active)
                                                <flux:menu.item
                                                    x-on:click="showDeleteTermModal = true"
                                                    wire:click.stop.prevent="confirmDeleteTerm({{ $term->id }})"
                                                    icon="trash"
                                                    variant="danger"
                                                >Delete</flux:menu.item>
                                            @endif
                                        </flux:menu>
                                    </flux:dropdown>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="7" class="py-0">
                                    <x-attendance-empty-state icon="calendar-days" title="No academic terms found." />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>

            <x-attendance-pagination
                :paginator="$terms"
                class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
            />
        </div>
    </div>

    <div x-show="showTermModal" x-cloak class="grc-modal-backdrop z-50" aria-hidden="false">
        <div class="grc-modal-frame mx-auto max-w-3xl">
            <div class="grc-modal-shell" role="dialog" aria-modal="true" aria-labelledby="newTermModalTitle">
                <div class="grc-modal-header">
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-zinc-100" id="newTermModalTitle">{{ $isEditing ? 'Edit Academic Term' : 'Create Academic Term' }}</h2>
                </div>

                <form wire:submit.prevent="saveTerm" class="space-y-4 px-5 py-4 sm:px-6">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200" for="academicYearStart">Academic Year Start<span class="text-rose-500">*</span></label>
                            <input id="academicYearStart" type="number" min="2000" max="2100" required placeholder="2025" wire:model.defer="academicYearStart" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('academicYearStart') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200" for="academicYearEnd">Academic Year End<span class="text-rose-500">*</span></label>
                            <input id="academicYearEnd" type="number" min="2001" max="2101" required placeholder="2026" wire:model.defer="academicYearEnd" class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                            @error('academicYearEnd') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="relative">
                            <x-form-dropdown
                                label="Semester"
                                model="semester"
                                :value="$semester"
                                required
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

                    <div class="grc-modal-footer">
                        <flux:button type="button" variant="ghost" x-on:click="showTermModal = false" wire:click="closeTermModal">Cancel</flux:button>
                        @if (! $isEditing)
                            <flux:button
                                type="button"
                                variant="ghost"
                                icon="plus"
                                :loading="false"
                                x-on:click="showTermModal = true"
                                wire:click="saveTerm(true)"
                                wire:loading.attr="disabled"
                                wire:target="saveTerm"
                            >
                                Create &amp; create another
                            </flux:button>
                        @endif
                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveTerm">
                            <span>{{ $isEditing ? 'Update' : 'Create' }}</span>
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <x-confirm-modal
        :show="$showActivateTermModal"
        title="Switch Active Academic Term"
        confirm-label="Set Active Term"
        confirm-action="proceedActivateTerm"
        cancel-action="cancelActivateTerm"
        variant="primary"
        z-index="z-[80]"
    >
        Set <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingActivateTermLabel }}</strong> as the global active academic term? Default queues, student portals, and attendance scopes will switch to this term.
    </x-confirm-modal>

    <x-confirm-modal
        :show="$showDeleteSelectedTermsModal"
        title="Delete Selected Academic Terms"
        confirm-label="Delete Selected"
        confirm-action="proceedDeleteSelectedTerms"
        cancel-action="cancelDeleteSelectedTerms"
        variant="danger"
        z-index="z-[80]"
    >
        Delete {{ count($selectedTermIds) }} selected inactive academic term(s)? Active terms are never deleted.
    </x-confirm-modal>

    <x-confirm-modal
        :show="$showDeleteTermModal"
        title="Delete Academic Term"
        confirm-label="Delete"
        confirm-action="proceedDeleteTerm"
        cancel-action="cancelDeleteTerm"
        variant="danger"
        z-index="z-[80]"
    >
        Are you sure you want to delete this academic term?
    </x-confirm-modal>
    @elseif ($activeTab === 'updating-periods')
        <livewire:scholarship-periods :embedded="true" :key="'ay-updating-periods'" />
    @elseif ($activeTab === 'renewal-windows')
        <livewire:renewal-windows :embedded="true" :key="'ay-renewal-windows'" />
    @endif
</div>
