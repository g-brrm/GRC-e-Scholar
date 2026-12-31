<div class="admin-page min-w-0">
    <x-admin-module-header
        title="Attendance Terminals"
        icon="qr-code"
        description="Launch attendance terminals and manage Gratis delegates and Fellowship & Caregroup scanners in one place."
        management-title="Terminals & Access Control"
        management-description="Open a scanning terminal or grant/revoke staff terminal access below."
    />

    <section class="grid w-full grid-cols-1 gap-4 xl:grid-cols-2" aria-label="Attendance terminal choices">
        @canany(['attendance_terminal.manage', 'attendance.terminal.use'])
            <article class="admin-card flex h-full flex-col overflow-hidden">
                <div class="flex min-w-0 items-start gap-3 border-b border-zinc-200 p-4 dark:border-[#2a2a32]">
                    <span class="admin-stat-icon bg-emerald-500/15 text-emerald-600 dark:text-emerald-400"><flux:icon.qr-code class="size-5" /></span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Gratis Attendance Terminal</h2>
                        <p class="mt-0.5 text-xs leading-5 text-zinc-500 dark:text-zinc-400">Use the existing Gratis QR attendance terminal.</p>
                    </div>
                </div>
                <div class="mt-auto p-4">
                    <flux:button size="sm" variant="primary" icon="qr-code" href="{{ route('attendance-terminal') }}" wire:navigate>Open Gratis Terminal</flux:button>
                </div>
            </article>
        @endcanany

        @can('scholarship.attendance.scan')
            <article class="admin-card flex h-full flex-col overflow-hidden">
                <div class="flex min-w-0 items-start gap-3 border-b border-zinc-200 p-4 dark:border-[#2a2a32]">
                    <span class="admin-stat-icon bg-sky-500/15 text-sky-600 dark:text-sky-400"><flux:icon.user-group class="size-5" /></span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Fellowship &amp; Caregroup Attendance Terminal</h2>
                        <p class="mt-0.5 text-xs leading-5 text-zinc-500 dark:text-zinc-400">Use the existing Fellowship and Caregroup scanning interface.</p>
                    </div>
                </div>
                <div class="mt-auto p-4">
                    <flux:button size="sm" variant="primary" icon="user-group" href="{{ route('scholarship.attendance.terminal') }}" wire:navigate>Open Fellowship &amp; Caregroup Terminal</flux:button>
                </div>
            </article>
        @endcan
    </section>

    @if ($staffRecords !== null)
        <section class="admin-card admin-card-pad mt-6 min-w-0" aria-label="Terminal access filters">
            <div class="admin-filters-label">Staff &amp; Terminal Access Filters</div>
            <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search name, ID, email"
                    aria-label="Search staff"
                    class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 lg:col-span-2"
                >
                <select wire:model.live="departmentFilter" aria-label="Filter by department" @disabled($isDepartmentScoped ?? false) class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm disabled:opacity-70 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    @if (! ($isDepartmentScoped ?? false))
                        <option value="all">All Departments</option>
                    @endif
                    @foreach ($departmentOptions as $deptId => $deptName)
                        <option value="{{ $deptId }}">{{ $deptName }}</option>
                    @endforeach
                    @if (($isDepartmentScoped ?? false) && empty($departmentOptions))
                        <option value="">No department assigned</option>
                    @endif
                </select>
                <select wire:model.live="terminalTypeFilter" aria-label="Filter by terminal type" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="all">All Terminal Types</option>
                    <option value="gratis">Gratis Terminal</option>
                    <option value="scanner">Fellowship &amp; Caregroup Scanner</option>
                </select>
                <div class="flex gap-2">
                    <select wire:model.live="accessFilter" aria-label="Filter by access state" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                        <option value="all">All Access States</option>
                        <option value="granted">Granted</option>
                        <option value="not_granted">Not Granted</option>
                    </select>
                    <x-filter-clear-button variant="filled" wire:click="clearFilters" />
                </div>
            </div>
        </section>

        @error('terminalAccess')
            <p role="alert" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/20 dark:text-rose-300">{{ $message }}</p>
        @enderror

        <div class="admin-card admin-table-panel mt-4">
            <div class="w-full overflow-x-auto scrollbar-hide">
                <flux:table class="w-full min-w-full text-sm">
                    <flux:table.columns>
                        <flux:table.column>Name</flux:table.column>
                        <flux:table.column>Employee ID</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Role</flux:table.column>
                        <flux:table.column>Terminal Access</flux:table.column>
                        <flux:table.column class="text-right">Actions</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($staffRecords as $staff)
                            @php
                                $hasGratis = $staff->hasDirectPermission('attendance.terminal.use');
                                $assignments = $staff->scholarshipScannerAssignments;
                            @endphp
                            <flux:table.row wire:key="terminal-staff-{{ $staff->id }}">
                                <flux:table.cell class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $staff->name }}</flux:table.cell>
                                <flux:table.cell>{{ $staff->user_code ?? '—' }}</flux:table.cell>
                                <flux:table.cell>{{ $staff->department?->name ?? '—' }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge class="grc-tag" size="sm" color="zinc">{{ str($staff->primaryRoleName() ?? 'staff')->headline() }}</flux:badge>
                                </flux:table.cell>
                                <flux:table.cell>
                                    @php
                                        $hasFellowshipScanner = $assignments->contains('area', 'Fellowship');
                                        $hasCaregroupScanner = $assignments->contains('area', 'Caregroup');
                                    @endphp
                                    <div class="flex flex-wrap items-center gap-1">
                                        @if ($hasGratis)
                                            <flux:badge class="grc-tag" size="sm" color="emerald">Gratis Terminal</flux:badge>
                                        @endif
                                        @if ($hasFellowshipScanner)
                                            <flux:badge class="grc-tag" size="sm" color="sky">Fellowship Scanner</flux:badge>
                                        @endif
                                        @if ($hasCaregroupScanner)
                                            <flux:badge class="grc-tag" size="sm" color="amber">Caregroup Scanner</flux:badge>
                                        @endif
                                        @if (! $hasGratis && ! $hasFellowshipScanner && ! $hasCaregroupScanner)
                                            <flux:badge class="grc-tag" size="sm" color="zinc">No Access</flux:badge>
                                        @endif
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                    @php
                                        $hasRowActions = $canManageGratis || $canManageScanners;
                                    @endphp
                                    @if ($hasRowActions)
                                        <flux:dropdown position="bottom" align="end">
                                            <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                            <flux:menu>
                                                @if ($canManageGratis)
                                                    @if ($hasGratis)
                                                        <flux:menu.item wire:click="confirmRevokeGratisAccess({{ $staff->id }}, {{ Js::from($staff->name) }})" icon="no-symbol" variant="danger">Revoke Gratis Access</flux:menu.item>
                                                    @else
                                                        <flux:menu.item wire:click="grantGratisAccess({{ $staff->id }})" wire:loading.attr="disabled" wire:target="grantGratisAccess" icon="key">Grant Gratis Access</flux:menu.item>
                                                    @endif
                                                @endif
                                                @if ($canManageScanners)
                                                    @if ($hasFellowshipScanner)
                                                        <flux:menu.item wire:click="confirmRevokeScanner({{ $staff->id }}, 'Fellowship', {{ Js::from($staff->name) }})" icon="no-symbol" variant="danger">Revoke Fellowship Scanner</flux:menu.item>
                                                    @else
                                                         <flux:menu.item wire:click="grantScannerArea({{ $staff->id }}, 'Fellowship')" wire:loading.attr="disabled" wire:target="grantScannerArea" icon="qr-code">Grant Fellowship Scanner</flux:menu.item>
                                                    @endif
                                                    @if ($hasCaregroupScanner)
                                                        <flux:menu.item wire:click="confirmRevokeScanner({{ $staff->id }}, 'Caregroup', {{ Js::from($staff->name) }})" icon="no-symbol" variant="danger">Revoke Caregroup Scanner</flux:menu.item>
                                                    @else
                                                         <flux:menu.item wire:click="grantScannerArea({{ $staff->id }}, 'Caregroup')" wire:loading.attr="disabled" wire:target="grantScannerArea" icon="qr-code">Grant Caregroup Scanner</flux:menu.item>
                                                    @endif
                                                @endif
                                            </flux:menu>
                                        </flux:dropdown>
                                    @else
                                        <span class="text-xs text-zinc-400">—</span>
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="6" class="py-0">
                                    <x-attendance-empty-state icon="users" title="No staff records found." />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>
            <x-attendance-pagination :paginator="$staffRecords" class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800" />
        </div>
    @endif

    <x-confirm-modal
        :show="$showRevokeModal"
        :title="$pendingRevokeType === 'gratis' ? 'Revoke Gratis Terminal Access' : 'Revoke '.$pendingRevokeArea.' Scanner'"
        confirm-label="Revoke"
        confirm-action="proceedRevoke"
        cancel-action="cancelRevoke"
        variant="danger"
    >
        @if ($pendingRevokeType === 'gratis')
            Revoke Gratis attendance terminal access for <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingRevokeName ?: 'this staff member' }}</strong>?
        @else
            Revoke <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingRevokeArea }}</strong> scanner access for <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $pendingRevokeName ?: 'this staff member' }}</strong>?
        @endif
    </x-confirm-modal>
</div>
