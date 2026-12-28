<div
    x-data="{
        showModal: $wire.entangle('showModal'),
        showDetailsModal: $wire.entangle('showDetailsModal'),
        showScholarDrawer: $wire.entangle('showScholarDrawer'),
        showTrackModal: $wire.entangle('showTrackModal'),
    }"
    class="admin-page min-w-0"
>
    @if ($isDepartmentManager && ! $isStaff)
        <div class="space-y-3 lg:hidden" data-mobile-dept-duty>
            <div class="flex items-center gap-2">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search scholar"
                    aria-label="Search scholar"
                    class="min-h-10 min-w-0 flex-1 rounded-xl border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                >
                <button
                    type="button"
                    wire:click="openCreateModal"
                    x-on:click="showModal = true"
                    class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-xl bg-[#AB0A0A] px-3.5 text-xs font-semibold text-white transition active:scale-[0.98]"
                >
                    Add shift
                </button>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div class="rounded-xl bg-zinc-100 p-2.5 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Scholars</div>
                    <div class="mt-0.5 text-lg font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $dutyStats['total'] }}</div>
                </div>
                <div class="rounded-xl bg-zinc-100 p-2.5 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Scheduled</div>
                    <div class="mt-0.5 text-lg font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $dutyStats['scheduled'] }}</div>
                </div>
                <div class="rounded-xl bg-zinc-100 p-2.5 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Behind</div>
                    <div class="mt-0.5 text-lg font-semibold tabular-nums text-amber-600 dark:text-amber-400">{{ $dutyStats['needs_action'] }}</div>
                </div>
            </div>

            <section class="admin-card overflow-hidden">
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($scholars as $scholar)
                        @php
                            $mShifts = $scholar->studentDutySchedules;
                            $mPrimaryShift = $mShifts->firstWhere('status', 'scheduled') ?? $mShifts->first();
                            $mVerifiedHours = (float) $scholar->gratisHours->whereNotNull('verified_at')->sum('hours');
                            $mHoursText = rtrim(rtrim(number_format($mVerifiedHours, 2, '.', ''), '0'), '.');
                            $mHoursClass = $mVerifiedHours >= $requiredHours
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : ($mVerifiedHours < ($requiredHours * 0.5) ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-500 dark:text-zinc-400');
                        @endphp
                        <button
                            type="button"
                            wire:click="openScholarDrawer({{ $scholar->id }})"
                            wire:key="mobile-duty-scholar-{{ $scholar->id }}"
                            class="mobile-list-row flex w-full items-center justify-between gap-3 px-3.5 py-3 text-left"
                        >
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $scholar->name }}</div>
                                <div class="mt-0.5 truncate text-xs text-zinc-500 dark:text-zinc-400">
                                    @if ($mPrimaryShift?->starts_at)
                                        {{ $mPrimaryShift->starts_at->copy()->setTimezone(\App\Support\SystemSettings::string('app.display_timezone', 'Asia/Manila'))->format('D · g:i A') }}
                                        @if ($mPrimaryShift->ends_at)
                                            – {{ $mPrimaryShift->ends_at->copy()->setTimezone(\App\Support\SystemSettings::string('app.display_timezone', 'Asia/Manila'))->format('g:i A') }}
                                        @endif
                                    @else
                                        No shift scheduled
                                    @endif
                                </div>
                                <div class="mt-0.5 text-xs font-medium {{ $mHoursClass }}">{{ $mHoursText }} / {{ $requiredHours }} hrs rendered</div>
                            </div>
                            <flux:icon name="chevron-right" class="size-4 shrink-0 text-zinc-400" />
                        </button>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">
                            No scholars scheduled in your department.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    @endif

    <div class="{{ $isDepartmentManager && ! $isStaff ? 'hidden lg:block' : '' }}">
    <x-admin-module-header
        title="Gratis Duty"
        icon="calendar-days"
        description="Track scholar duty tracks, planned shifts, advance requests, and verified hours in one unified table."
        management-title="Duty Management"
        management-description="Filter by academic term or status, schedule shifts, and review advance duty requests."
    >
        <x-slot:actions>
            <flux:button type="button" size="sm" variant="primary" icon="plus" wire:click="openCreateModal" x-on:click="showModal = true" class="w-full shrink-0 justify-center sm:w-auto">
                Add shift
            </flux:button>
        </x-slot:actions>
    </x-admin-module-header>

    <x-admin-stat-strip
        label="Gratis duty summary"
        key-prefix="duty-stat"
        :stats="[
            ['label' => 'Total scholars', 'value' => $dutyStats['total'], 'icon' => 'users', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Scheduled shifts', 'value' => $dutyStats['scheduled'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Needs action', 'value' => $dutyStats['needs_action'], 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ]"
    />
    </div>

    @if ($isDepartmentManager && ! $isStaff && $currentDepartmentId === '')
        <div role="alert" class="mt-4 rounded-xl border border-amber-500/30 bg-amber-500/5 p-4 text-sm text-amber-800 dark:text-amber-200">
            Your account has no department assigned. Ask an administrator to assign one before managing duty schedules.
        </div>
    @endif

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Gratis duty filters">
        <div class="flex items-center justify-between gap-2">
            <div class="admin-filters-label">Filters</div>
            @if (trim($search) !== '' || $statusFilter !== 'all')
                <x-filter-clear-button size="xs" variant="ghost" wire:click="clearFilters" />
            @endif
        </div>
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="sr-only" for="gratis-duty-search">Search scholars by name or ID</label>
            <input
                id="gratis-duty-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search scholar name or ID"
                aria-label="Search scholars"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 sm:col-span-2"
            >
            <label class="sr-only" for="gratis-duty-term-filter">Filter by academic term</label>
            <select
                id="gratis-duty-term-filter"
                wire:model.live="filterTermId"
                aria-label="Filter by academic term"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                <option value="all">All terms</option>
                @foreach ($academicTerms as $term)
                    <option value="{{ $term->id }}">{{ $term->label }}{{ $term->is_active ? ' (Active)' : '' }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="gratis-duty-status-filter">Filter by duty status</label>
            <select
                id="gratis-duty-status-filter"
                wire:model.live="statusFilter"
                aria-label="Filter scholars"
                class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
            >
                <option value="all">All statuses</option>
                <option value="needs_action">Needs Action{{ $needsActionCount > 0 ? " ({$needsActionCount})" : '' }}</option>
                <option value="scheduled">Scheduled</option>
                <option value="no_shift">No Shift</option>
            </select>
        </div>
    </section>

    <div class="admin-card admin-table-panel mt-4">
        @if ($canReviewAdvanceDuty || $canVerifyGratisHours)
            <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-3 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    @if ($selectableScholarIds !== [])
                        <label class="inline-flex min-h-9 items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                            <input type="checkbox" wire:model.live="selectPage" class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950" aria-label="Select scholars on this page">
                            Select page
                        </label>
                    @else
                        <span class="text-sm text-zinc-500 dark:text-zinc-400" role="status">No scholars on this page</span>
                    @endif
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($selectedItemIds) }} selected</span>
                    @if ($selectedItemIds !== [])
                        <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="clearBulkSelection">Clear Selection</flux:button>
                    @endif
                </div>
                <x-bulk-action-menu
                    :selected-count="count($selectedItemIds)"
                    selected-label="scholars"
                    single-selection-message="Select at least one more scholar to open bulk actions."
                    :bare="true"
                >
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="check-circle"
                        class="w-full cursor-pointer"
                        wire:click="bulkVerifySelected"
                        wire:loading.attr="disabled"
                        wire:target="bulkVerifySelected"
                    >Verify selected pending duty</flux:menu.item>
                    <flux:menu.item
                        as="button"
                        type="button"
                        icon="check-badge"
                        class="w-full cursor-pointer"
                        wire:click="prepareApproveAllReady"
                        wire:loading.attr="disabled"
                        wire:target="prepareApproveAllReady"
                        data-manual-bulk-approval
                    >Verify pending (matching filters)</flux:menu.item>
                </x-bulk-action-menu>
            </div>
        @endif
        @error('bulk')
            <p role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror
        <div class="{{ $isDepartmentManager && ! $isStaff ? 'hidden lg:block ' : '' }}w-full min-w-0 overflow-x-auto" data-responsive-table="scroll" role="region" aria-label="Gratis duty table" tabindex="0">
            <flux:table class="w-full min-w-full text-sm">
                <flux:table.columns>
                    <flux:table.column class="w-10"></flux:table.column>
                    <flux:table.column>Scholar</flux:table.column>
                    <flux:table.column>Duty Track</flux:table.column>
                    <flux:table.column>Planned Shift</flux:table.column>
                    <flux:table.column>Advance Request</flux:table.column>
                    <flux:table.column class="min-w-48 px-6">Gratis Hours</flux:table.column>
                    <flux:table.column align="center" class="min-w-48 px-6">Status</flux:table.column>
                    <flux:table.column class="text-right">Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($scholars as $scholar)
                        @php
                            $assignment = $scholar->studentDutyAssignments->first();
                            $shifts = $scholar->studentDutySchedules;
                            $primaryShift = $shifts->firstWhere('status', 'scheduled') ?? $shifts->first();
                            $extraShiftCount = max(0, $shifts->count() - ($primaryShift ? 1 : 0));

                            $pendingAdvance = $scholar->gratisHours
                                ->where('duty_type', 'advance_duty')
                                ->whereNull('verified_at');
                            $firstPendingAdvance = $pendingAdvance->first();

                            $verifiedHours = (float) $scholar->gratisHours
                                ->whereNotNull('verified_at')
                                ->sum('hours');
                            $pendingRegular = $scholar->gratisHours
                                ->where('duty_type', '!=', 'advance_duty')
                                ->whereNull('verified_at');
                            $firstPendingRegular = $pendingRegular->first();

                            $needsAction = $firstPendingAdvance !== null || $firstPendingRegular !== null;
                            if ($needsAction) {
                                $rowStatusLabel = 'Needs Action';
                                $rowStatusColor = 'amber';
                            } elseif ($verifiedHours >= $requiredHours) {
                                $rowStatusLabel = 'Complete';
                                $rowStatusColor = 'emerald';
                            } elseif ($primaryShift && $primaryShift->status === 'scheduled') {
                                $rowStatusLabel = 'Scheduled';
                                $rowStatusColor = 'sky';
                            } else {
                                $rowStatusLabel = 'No Shift';
                                $rowStatusColor = 'zinc';
                            }
                        @endphp
                        <flux:table.row
                            wire:key="gratis-scholar-{{ $scholar->id }}"
                            wire:click="openScholarDrawer({{ $scholar->id }})"
                            class="cursor-pointer"
                        >
                            <flux:table.cell wire:click.stop>
                                @if (isset($selectableScholarIdLookup[$scholar->id]))
                                    <input
                                        type="checkbox"
                                        value="{{ $scholar->id }}"
                                        wire:model.live="selectedItemIds"
                                        aria-label="Select {{ $scholar->name }} for bulk duty verification"
                                        class="size-4 rounded border-zinc-300 text-sky-600 focus:ring-sky-500 dark:border-zinc-700 dark:bg-zinc-950"
                                    >
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $scholar->name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $scholar->user_code ?: 'No ID' }} · {{ $scholar->department?->name ?? 'No dept' }}
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($assignment)
                                    <flux:badge class="grc-tag" size="sm" :color="$assignment->duty_type === 'advance_duty' ? 'amber' : 'blue'">
                                        {{ $assignment->label() }}
                                    </flux:badge>
                                    <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        @if ($assignment->batch)
                                            Batch {{ $assignment->batch->batch_number }}
                                        @elseif ($assignment->paper_reference)
                                            Ref: {{ $assignment->paper_reference }}
                                        @else
                                            {{ $assignment->starts_on?->format('M d') ?? '—' }} – {{ $assignment->ends_on?->format('M d') ?? '—' }}
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Unassigned</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell class="whitespace-nowrap">
                                @if ($primaryShift)
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                            {{ $primaryShift->starts_at?->copy()->setTimezone('Asia/Manila')->format('D, M d') }}
                                        </span>
                                        <flux:badge class="grc-tag" size="sm" :color="$primaryShift->status === 'scheduled' ? 'blue' : 'zinc'">
                                            {{ str($primaryShift->status)->replace('_', ' ')->title() }}
                                        </flux:badge>
                                    </div>
                                    <div class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $primaryShift->starts_at?->copy()->setTimezone('Asia/Manila')->format('h:i A') }}–{{ $primaryShift->ends_at?->copy()->setTimezone('Asia/Manila')->format('h:i A') }}
                                        @if ($canSelectEmployee && $primaryShift->employee)
                                            · {{ $primaryShift->employee->name }}
                                        @endif
                                        @if ($extraShiftCount > 0)
                                            · +{{ $extraShiftCount }} more
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">No shift</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($firstPendingAdvance)
                                    <flux:badge class="grc-tag" size="sm" color="amber">
                                        {{ number_format((float) $pendingAdvance->sum('hours'), 1) }}h pending
                                    </flux:badge>
                                @else
                                    <span class="text-xs text-zinc-400">—</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell class="min-w-48 whitespace-nowrap px-6">
                                <div class="font-medium tabular-nums text-zinc-900 dark:text-zinc-100">
                                    {{ number_format($verifiedHours, 1) }} / {{ $requiredHours }} hrs
                                </div>
                                @if ($firstPendingRegular)
                                    <div class="mt-0.5 text-xs text-amber-600 dark:text-amber-400">
                                        +{{ number_format((float) $pendingRegular->sum('hours'), 1) }}h unverified
                                    </div>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell @class(['min-w-48 px-6', 'cursor-default' => $rowStatusLabel === 'No Shift']) x-on:click.stop align="center">
                                <flux:badge class="grc-tag" size="sm" :color="$rowStatusColor">
                                    {{ $rowStatusLabel }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right" x-on:click.stop>
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openScholarDrawer({{ $scholar->id }})" icon="identification">Details</flux:menu.item>
                                        <flux:menu.item wire:click="openCreateShiftForStudent({{ $scholar->id }})" icon="plus">Add shift</flux:menu.item>
                                        @if ($canManageTrack)
                                            <flux:menu.item wire:click="openTrackModal({{ $scholar->id }})" icon="adjustments-horizontal">{{ $assignment ? 'Edit track' : 'Assign track' }}</flux:menu.item>
                                        @endif
                                        @if ($firstPendingAdvance && $canReviewAdvanceDuty)
                                            <flux:menu.separator />
                                            <flux:menu.item wire:click="approveAdvanceDuty({{ $firstPendingAdvance->id }})" wire:loading.attr="disabled" wire:target="approveAdvanceDuty,verifyGratisHour" icon="check-circle">Approve advance duty</flux:menu.item>
                                            <flux:menu.item wire:click="confirmRejectAdvanceDuty({{ $firstPendingAdvance->id }})" icon="x-circle" variant="danger">Reject advance duty</flux:menu.item>
                                        @endif
                                        @if ($firstPendingRegular && $canVerifyGratisHours)
                                            <flux:menu.item wire:click="verifyGratisHour({{ $firstPendingRegular->id }})" wire:loading.attr="disabled" wire:target="approveAdvanceDuty,verifyGratisHour" icon="check">Verify hours</flux:menu.item>
                                        @endif
                                        @if ($primaryShift)
                                            <flux:menu.separator />
                                            <flux:menu.item wire:click="openViewModal({{ $primaryShift->id }})" icon="eye">View shift</flux:menu.item>
                                            @if ($primaryShift->status === 'scheduled' && $canEditSchedules)
                                                <flux:menu.item wire:click="openEditModal({{ $primaryShift->id }})" icon="pencil-square">Edit shift</flux:menu.item>
                                            @endif
                                            @if ($primaryShift->status === 'scheduled')
                                                <flux:menu.item wire:click="confirmCancelSchedule({{ $primaryShift->id }})" icon="x-mark" variant="danger">Cancel shift</flux:menu.item>
                                            @endif
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-0">
                                <x-attendance-empty-state icon="calendar-days" title="No scholars or duty schedules found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
        <x-attendance-pagination
            :paginator="$scholars"
            class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800"
        />
    </div>

    {{-- Scholar Duty Information Modal (content-fitted width & height) --}}
    <flux:modal
        name="scholar-duty-information"
        wire:model="showScholarDrawer"
        @close="closeScholarDrawer"
        :closable="false"
        class="grc-modal-shell grc-user-info-modal w-full"
    >
        @if ($selectedScholar)
            @php
                $drawerAssignment = $selectedScholar->studentDutyAssignments->first();
                $drawerShifts = $selectedScholar->studentDutySchedules;
                $drawerHours = $selectedScholar->gratisHours;
                $drawerVerified = (float) $drawerHours->whereNotNull('verified_at')->sum('hours');
                $drawerPendingCount = $drawerHours->whereNull('verified_at')->count();
                $hoursPercent = $requiredHours > 0 ? min(100, (int) round(($drawerVerified / $requiredHours) * 100)) : 0;
                $hoursBar = $hoursPercent >= 100 ? 'bg-emerald-500' : ($hoursPercent >= 50 ? 'bg-sky-500' : 'bg-amber-500');
            @endphp

            <div class="flex max-h-[calc(100dvh-5rem)] min-h-0 flex-col" x-data="{ scrolled: false }">
                <header
                    class="shrink-0 border-b border-zinc-200/80 bg-transparent pb-3 transition-shadow dark:border-zinc-700/80"
                    :class="scrolled ? 'shadow-[0_8px_16px_-12px_rgba(0,0,0,0.35)]' : ''"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h1 class="truncate text-xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $selectedScholar->name }}</h1>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1.5 text-sm text-zinc-500 dark:text-zinc-400">
                                <span class="font-mono text-xs font-semibold text-zinc-700 dark:text-zinc-200">{{ $selectedScholar->user_code ?: 'No student ID' }}</span>
                                <span aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</span>
                                <span class="truncate">{{ $selectedScholar->department?->name ?? 'No department' }}</span>
                                <flux:badge size="sm" :color="$selectedScholar->status === 'active' ? 'emerald' : 'zinc'">{{ ucfirst($selectedScholar->status ?? 'active') }}</flux:badge>
                            </div>
                        </div>
                        @if (filled($selectedScholar->user_code))
                            <flux:button
                                size="sm"
                                variant="ghost"
                                x-on:click="navigator.clipboard?.writeText({{ Js::from($selectedScholar->user_code) }})"
                            >Copy student ID</flux:button>
                        @endif
                    </div>
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto pr-1" x-on:scroll="scrolled = $event.target.scrollTop > 4">
                    <div class="grid grid-cols-2 gap-2 pt-4 sm:grid-cols-4">
                        <div class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                            <p class="text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Gratis Hours</p>
                            <div class="mt-1 text-lg font-semibold tabular-nums text-zinc-900 dark:text-white">{{ number_format($drawerVerified, 1) }} / {{ $requiredHours }}</div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800" role="presentation">
                                <div class="h-full rounded-full {{ $hoursBar }}" style="width: {{ $hoursPercent }}%"></div>
                            </div>
                        </div>
                        <div class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                            <p class="text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Duty Track</p>
                            <div class="mt-1 truncate text-lg font-semibold text-zinc-900 dark:text-white">{{ $drawerAssignment ? $drawerAssignment->label() : 'Unassigned' }}</div>
                            <p class="mt-1 truncate text-xs text-zinc-500 dark:text-zinc-400">
                                @if ($drawerAssignment?->batch)
                                    Batch {{ $drawerAssignment->batch->batch_number }}
                                @elseif ($drawerAssignment?->paper_reference)
                                    Ref: {{ $drawerAssignment->paper_reference }}
                                @else
                                    Current term track
                                @endif
                            </p>
                        </div>
                        <div class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                            <p class="text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Planned Shifts</p>
                            <div class="mt-1 text-lg font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $drawerShifts->count() }}</div>
                            <p class="mt-1 truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $drawerShifts->where('status', 'scheduled')->count() }} scheduled</p>
                        </div>
                        <div class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                            <p class="text-[0.6875rem] font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Pending Review</p>
                            <div class="mt-1 text-lg font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $drawerPendingCount }}</div>
                            <p class="mt-1 truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $drawerPendingCount > 0 ? 'Awaiting approval' : 'All caught up' }}</p>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-4 lg:grid-cols-3">
                        {{-- Duty Track Card --}}
                        <section class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700/80 dark:bg-zinc-900">
                            <div class="flex items-center justify-between gap-2 px-4 pb-3 pt-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg border border-zinc-200 bg-zinc-100 text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                        <flux:icon name="adjustments-horizontal" class="size-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Duty Track</h3>
                                        <p class="text-[0.6875rem] font-medium text-zinc-500 dark:text-zinc-400">{{ $drawerAssignment ? $drawerAssignment->label() : 'Not assigned' }}</p>
                                    </div>
                                </div>
                            </div>
                            <dl class="border-t border-zinc-200/80 dark:border-zinc-700/70">
                                @if ($drawerAssignment)
                                    <div class="flex items-baseline justify-between gap-4 border-b border-zinc-100 px-4 py-2 dark:border-zinc-700/50">
                                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Type</dt>
                                        <dd class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $drawerAssignment->label() }}</dd>
                                    </div>
                                    <div class="flex items-baseline justify-between gap-4 border-b border-zinc-100 px-4 py-2 dark:border-zinc-700/50">
                                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Schedule</dt>
                                        <dd class="text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                            {{ $drawerAssignment->starts_on?->format('M d') ?? '—' }} – {{ $drawerAssignment->ends_on?->format('M d, Y') ?? '—' }}
                                        </dd>
                                    </div>
                                    @if ($drawerAssignment->paper_reference)
                                        <div class="flex items-baseline justify-between gap-4 px-4 py-2">
                                            <dt class="text-xs text-zinc-500 dark:text-zinc-400">Paper Ref</dt>
                                            <dd class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $drawerAssignment->paper_reference }}</dd>
                                        </div>
                                    @endif
                                @else
                                    <div class="px-4 py-7 text-center text-xs text-zinc-500 dark:text-zinc-400">No duty track assigned for this term.</div>
                                @endif
                            </dl>
                        </section>

                        {{-- Planned Shifts Card --}}
                        <section class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700/80 dark:bg-zinc-900">
                            <div class="flex items-center justify-between gap-2 px-4 pb-3 pt-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg border border-zinc-200 bg-zinc-100 text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                        <flux:icon name="calendar-days" class="size-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Planned Shifts</h3>
                                        <p class="text-[0.6875rem] font-medium tabular-nums text-zinc-500 dark:text-zinc-400">{{ $drawerShifts->count() }} total</p>
                                    </div>
                                </div>
                            </div>
                            <div class="divide-y divide-zinc-200/80 border-t border-zinc-200/80 dark:divide-zinc-700/50 dark:border-zinc-700/70">
                                @forelse ($drawerShifts as $shift)
                                    <div class="flex items-center justify-between gap-2 px-4 py-2.5 text-sm" wire:key="drawer-shift-{{ $shift->id }}">
                                        <div class="min-w-0">
                                            <div class="truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $shift->starts_at?->copy()->setTimezone('Asia/Manila')->format('D, M d · h:i A') }}</div>
                                            <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $shift->employee?->name ?? 'No employee' }}</div>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1">
                                            <flux:badge size="sm" :color="$shift->status === 'scheduled' ? 'blue' : 'zinc'">{{ str($shift->status)->title() }}</flux:badge>
                                            <flux:button type="button" size="xs" variant="ghost" wire:click="openViewModal({{ $shift->id }})">View</flux:button>
                                            @if ($shift->status === 'scheduled' && $canEditSchedules)
                                                <flux:button type="button" size="xs" variant="ghost" wire:click="openEditModal({{ $shift->id }})">Edit</flux:button>
                                                <flux:button type="button" size="xs" variant="ghost" class="text-rose-600 dark:text-rose-400" wire:click="confirmCancelSchedule({{ $shift->id }})">Cancel</flux:button>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="px-4 py-7 text-center text-xs text-zinc-500 dark:text-zinc-400">No planned shifts yet.</div>
                                @endforelse
                            </div>
                        </section>

                        {{-- Gratis Records Card --}}
                        <section class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700/80 dark:bg-zinc-900">
                            <div class="flex items-center justify-between gap-2 px-4 pb-3 pt-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg border border-zinc-200 bg-zinc-100 text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                        <flux:icon name="clock" class="size-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Gratis records</h3>
                                        <p class="text-[0.6875rem] font-medium tabular-nums text-zinc-500 dark:text-zinc-400">{{ number_format($drawerVerified, 1) }} hrs verified</p>
                                    </div>
                                </div>
                            </div>
                            <div class="divide-y divide-zinc-200/80 border-t border-zinc-200/80 dark:divide-zinc-700/50 dark:border-zinc-700/70">
                                @forelse ($drawerHours as $entry)
                                    <div class="flex items-center justify-between gap-2 px-4 py-2.5 text-sm" wire:key="drawer-hour-{{ $entry->id }}">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 font-medium tabular-nums text-zinc-900 dark:text-zinc-100">
                                                <span>{{ number_format((float) $entry->hours, 1) }} hrs</span>
                                                <flux:badge size="sm" :color="$entry->verified_at ? 'emerald' : 'amber'">{{ $entry->verified_at ? 'Verified' : 'Pending' }}</flux:badge>
                                                @if (! $entry->verified_at)
                                                    <x-review.days-waiting-badge :since="$entry->created_at" />
                                                @endif
                                            </div>
                                            <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $entry->dutyTypeLabel() }} · {{ $entry->created_at?->format('M d, Y') }}</div>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1">
                                            @if (! $entry->verified_at && $entry->duty_type === 'advance_duty' && $canReviewAdvanceDuty)
                                                <flux:button type="button" size="xs" variant="primary" wire:click="approveAdvanceDuty({{ $entry->id }})" wire:loading.attr="disabled" wire:target="approveAdvanceDuty,verifyGratisHour">Approve</flux:button>
                                                <flux:button type="button" size="xs" variant="ghost" class="text-rose-600 dark:text-rose-400" wire:click="confirmRejectAdvanceDuty({{ $entry->id }})">Reject</flux:button>
                                            @elseif (! $entry->verified_at && $canVerifyGratisHours)
                                                <flux:button type="button" size="xs" variant="primary" wire:click="verifyGratisHour({{ $entry->id }})" wire:loading.attr="disabled" wire:target="approveAdvanceDuty,verifyGratisHour">Verify</flux:button>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="px-4 py-7 text-center text-xs text-zinc-500 dark:text-zinc-400">No Gratis records yet.</div>
                                @endforelse
                            </div>
                        </section>
                    </div>
                </div>

                <footer class="mt-4 flex shrink-0 justify-end border-t border-zinc-200/80 pt-3 dark:border-zinc-700/80">
                    <flux:button type="button" size="sm" variant="outline" wire:click="closeScholarDrawer">Close</flux:button>
                </footer>
            </div>
        @endif
    </flux:modal>

    {{-- Single Shift Details Modal --}}
    <div x-show="showDetailsModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Duty schedule details">
        <div class="grc-modal-shell w-full max-w-2xl" x-on:click.stop>
            <header class="border-b border-zinc-200/80 pb-3 dark:border-zinc-700/80">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="truncate text-xl font-bold tracking-tight text-zinc-900 dark:text-white">Duty schedule details</h2>
                        @if ($viewingSchedule)
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1.5 text-sm text-zinc-500 dark:text-zinc-400">
                                <span class="font-mono text-xs font-semibold text-zinc-700 dark:text-zinc-200">{{ $viewingSchedule->student?->user_code ?: 'No student ID' }}</span>
                                <span aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</span>
                                <span class="truncate">{{ $viewingSchedule->student?->name ?? 'No student on file' }}</span>
                                <flux:badge size="sm" :color="$viewingSchedule->status === 'scheduled' ? 'blue' : 'zinc'">{{ str($viewingSchedule->status)->replace('_', ' ')->title() }}</flux:badge>
                            </div>
                        @endif
                    </div>
                    <flux:button type="button" size="sm" variant="ghost" wire:click="closeDetailsModal" x-on:click="showDetailsModal = false">Close</flux:button>
                </div>
            </header>
            @if ($viewingSchedule)
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-detail-card title="Student" icon="user" accent="sky">
                        <x-detail-row label="Student" :value="$viewingSchedule->student?->name ?? '—'" />
                        <x-detail-row label="Student ID" :value="$viewingSchedule->student?->user_code ?? '—'" />
                        <x-detail-row label="Department" :value="$viewingSchedule->department?->name ?? '—'" />
                        <x-detail-row label="Academic term" :value="$viewingSchedule->academicTerm?->label ?? '—'" />
                        <x-detail-row label="Assigned employee" :value="$viewingSchedule->employee?->name ?? '—'" />
                    </x-detail-card>
                    <x-detail-card title="Duty shift" icon="clock" accent="violet">
                        <x-detail-row label="Day" :value="$viewingSchedule->starts_at?->copy()->setTimezone('Asia/Manila')->format('l') ?? '—'" />
                        <x-detail-row label="Time" :value="$viewingSchedule->starts_at?->copy()->setTimezone('Asia/Manila')->format('h:i A').' – '.$viewingSchedule->ends_at?->copy()->setTimezone('Asia/Manila')->format('h:i A')" />
                        <x-detail-row label="Status">
                            <flux:badge size="sm" :color="$viewingSchedule->status === 'scheduled' ? 'blue' : 'zinc'">{{ str($viewingSchedule->status)->replace('_', ' ')->title() }}</flux:badge>
                        </x-detail-row>
                        <x-detail-row label="Notes" :value="filled($viewingSchedule->notes) ? $viewingSchedule->notes : 'No notes'" long />
                    </x-detail-card>
                </div>
                <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">Planned shifts do not add Gratis hours; verified scans remain the source of attendance credit.</p>
            @else
                <p class="mt-6 text-sm text-zinc-500 dark:text-zinc-400">This duty schedule is no longer available.</p>
            @endif
        </div>
    </div>

    {{-- Create / Edit Shift Modal --}}
    <div x-show="showModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="{{ $editingScheduleId ? 'Edit duty schedule' : 'Create duty schedule' }}">
        <div class="grc-modal-shell w-full max-w-2xl" x-on:click.stop>
            <flux:heading size="lg">{{ $editingScheduleId ? 'Edit duty schedule' : 'Create duty schedule' }}</flux:heading>
            <flux:subheading class="mt-1">Planned shifts do not credit Gratis hours until the scholar scans in and out.</flux:subheading>
            <form wire:submit="save" class="mt-6 space-y-5">
                <flux:select wire:model.live="academicTermId" label="Academic term" required>
                    <option value="">Select a term</option>
                    @foreach ($academicTerms as $term)
                        <option value="{{ $term->id }}">{{ $term->label }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="studentId" label="Student" required :disabled="$students->isEmpty()">
                    <option value="">{{ $academicTermId === '' ? 'Select an academic term first' : 'Select an enrolled student' }}</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->name }} · {{ $student->user_code }}</option>
                    @endforeach
                </flux:select>
                @error('student') <flux:error name="student" /> @enderror
                @error('department') <flux:error name="department" /> @enderror
                @if ($academicTermId !== '' && $students->isEmpty())
                    <p class="-mt-3 text-sm text-amber-700 dark:text-amber-300">No active students are enrolled in this term for the available department scope.</p>
                @endif
                @if ($canSelectEmployee)
                    <flux:select wire:model="employeeId" label="Assigned employee" required :disabled="$employees->isEmpty()">
                        <option value="">{{ $studentId === '' ? 'Select a student first' : 'Select an assigned employee' }}</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->name }} · {{ $employee->user_code }}</option>
                        @endforeach
                    </flux:select>
                    @if ($studentId !== '' && $employees->isEmpty())
                        <p class="-mt-3 text-sm text-amber-700 dark:text-amber-300">No active employee has this department assigned in User Management.</p>
                    @endif
                @endif
                @error('employee') <flux:error name="employee" /> @enderror
                @error('academic_term_id') <flux:error name="academic_term_id" /> @enderror
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input type="datetime-local" wire:model="startsAt" label="Starts at (Manila)" required />
                    <flux:input type="datetime-local" wire:model="endsAt" label="Ends at (Manila)" required />
                </div>
                @error('starts_at') <flux:error name="starts_at" /> @enderror
                @error('ends_at') <flux:error name="ends_at" /> @enderror
                <flux:textarea wire:model="notes" label="Notes" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeModal" x-on:click="showModal = false">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">{{ $editingScheduleId ? 'Save changes' : 'Create schedule' }}</flux:button>
                </div>
            </form>
        </div>
    </div>

    {{-- Assign / Edit Duty Track Modal --}}
    <div x-show="showTrackModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Assign duty track">
        <div class="grc-modal-shell w-full max-w-lg" x-on:click.stop>
            <flux:heading size="lg">Duty Track Assignment</flux:heading>
            <flux:subheading class="mt-1">Choose Regular Duty (batch) or Advance Duty for this scholar.</flux:subheading>
            <form wire:submit="saveTrack" class="mt-5 space-y-4">
                <flux:select wire:model.live="trackDutyType" label="Duty track" required>
                    <option value="regular_duty">Regular Duty</option>
                    <option value="advance_duty">Advance Duty</option>
                </flux:select>

                @if ($trackDutyType === 'regular_duty')
                    <flux:select wire:model="trackBatchId" label="Duty batch" required>
                        <option value="">Select a batch</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}">
                                Batch {{ $batch->batch_number }} ({{ $batch->starts_on?->format('M d') }} – {{ $batch->ends_on?->format('M d, Y') }})
                            </option>
                        @endforeach
                    </flux:select>
                @else
                    <flux:input wire:model="trackPaperReference" label="Approved paper reference" required />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input type="date" wire:model="trackStartsOn" label="Starts on" />
                        <flux:input type="date" wire:model="trackEndsOn" label="Ends on" />
                    </div>
                @endif

                <flux:textarea wire:model="trackNotes" label="Notes" rows="2" />

                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeTrackModal" x-on:click="showTrackModal = false">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveTrack">Save track</flux:button>
                </div>
            </form>
        </div>
    </div>

    <x-review.approve-all-ready-modal
        :show="$showApproveAllReadyModal"
        :count="$approveAllReadyCount"
        entity-label="pending duty entries"
        action-label="Verify"
        confirm-action="approveAllReady"
        cancel-action="cancelApproveAllReady"
    />

    <x-confirm-modal
        :show="$showConfirmDutyActionModal"
        :title="$pendingDutyActionType === 'reject_advance' ? 'Reject Advance Duty Request' : 'Cancel Duty Shift'"
        :confirm-label="$pendingDutyActionType === 'reject_advance' ? 'Reject Request' : 'Cancel Shift'"
        confirm-action="proceedPendingDutyAction"
        cancel-action="cancelPendingDutyAction"
        variant="danger"
    >
        @if ($pendingDutyActionType === 'reject_advance')
            <div class="space-y-3">
                <p>Reject and remove this pending advance duty request? A reason is required and the scholar will be notified.</p>
                <x-review.reject-reason-presets
                    :presets="\App\Support\ReviewPresets::forWorkflow('advance_duty')"
                    model="rejectAdvanceReason"
                    label="Rejection reason"
                    maxlength="500"
                    required
                />
            </div>
        @else
            Cancel this scheduled duty shift? The scholar will no longer be scheduled for this slot.
        @endif
    </x-confirm-modal>
</div>
