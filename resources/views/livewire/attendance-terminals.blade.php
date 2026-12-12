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
            <article class="dash-card !p-0 flex h-full flex-col">
                <header class="dash-card-head !items-start">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-300"><flux:icon.qr-code class="size-4" /></span>
                        <div class="min-w-0">
                            <h2 class="dash-card-title">Gratis Attendance Terminal</h2>
                            <p class="mt-1 text-xs leading-5 text-zinc-500 dark:text-zinc-400">Use the existing Gratis QR attendance terminal.</p>
                        </div>
                    </div>
                </header>
                <div class="mt-auto p-4">
                    <flux:button size="sm" variant="primary" icon="qr-code" href="{{ route('attendance-terminal') }}" wire:navigate>Open Gratis Terminal</flux:button>
                </div>
            </article>
        @endcanany

        @can('scholarship.attendance.scan')
            <article class="dash-card !p-0 flex h-full flex-col">
                <header class="dash-card-head !items-start">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-violet-500/12 text-violet-600 dark:text-violet-300"><flux:icon.user-group class="size-4" /></span>
                        <div class="min-w-0">
                            <h2 class="dash-card-title">Fellowship &amp; Caregroup Attendance Terminal</h2>
                            <p class="mt-1 text-xs leading-5 text-zinc-500 dark:text-zinc-400">Use the existing Fellowship and Caregroup scanning interface.</p>
                        </div>
                    </div>
                </header>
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
                <select wire:model.live="departmentFilter" aria-label="Filter by department" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="all">All Departments</option>
                    @foreach ($departmentOptions as $deptId => $deptName)
                        <option value="{{ $deptId }}">{{ $deptName }}</option>
                    @endforeach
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
                    <flux:button type="button" size="sm" variant="filled" icon="x-mark" wire:click="clearFilters">Clear</flux:button>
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
                                <flux:table.cell class="font-mono text-xs">{{ $staff->user_code ?? '—' }}</flux:table.cell>
                                <flux:table.cell>{{ $staff->department?->name ?? '—' }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge class="grc-tag" size="sm" color="zinc">{{ str($staff->primaryRoleName() ?? 'staff')->headline() }}</flux:badge>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <div class="flex flex-wrap items-center gap-1">
                                        @if ($hasGratis)
                                            <flux:badge class="grc-tag" size="sm" color="emerald">Gratis Terminal</flux:badge>
                                        @endif
                                        @foreach ($assignments as $assignment)
                                            <flux:badge class="grc-tag" size="sm" color="sky">Scanner: {{ $assignment->area }}</flux:badge>
                                        @endforeach
                                        @if (! $hasGratis && $assignments->isEmpty())
                                            <flux:badge class="grc-tag" size="sm" color="zinc">No Access</flux:badge>
                                        @endif
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                        <flux:menu>
                                            @if ($canManageGratis)
                                                @if ($hasGratis)
                                                    <flux:menu.item wire:click="revokeGratisAccess({{ $staff->id }})" icon="no-symbol" variant="danger">Revoke Gratis Access</flux:menu.item>
                                                @else
                                                    <flux:menu.item wire:click="grantGratisAccess({{ $staff->id }})" icon="key">Grant Gratis Access</flux:menu.item>
                                                @endif
                                            @endif
                                            @if ($canManageScanners && $staff->hasRole('employee'))
                                                <flux:menu.item wire:click="openAssignScannerModal({{ $staff->id }})" icon="qr-code">Assign Fellowship/Caregroup Scanner</flux:menu.item>
                                                @foreach ($assignments as $assignment)
                                                    <flux:menu.item wire:click="revokeScanner({{ $staff->id }}, {{ Js::from($assignment->area) }})" icon="trash" variant="danger">Revoke Scanner ({{ $assignment->area }})</flux:menu.item>
                                                @endforeach
                                            @endif
                                        </flux:menu>
                                    </flux:dropdown>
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

    <div x-show="$wire.showAssignScannerModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Assign scanner area">
        <div class="grc-modal-shell grc-modal-confirm-shell max-w-md" x-on:click.stop>
            <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Assign Fellowship &amp; Caregroup Scanner</h3>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Select the scanning area for this employee.</p>
            <form wire:submit="assignScanner" class="mt-4 space-y-4">
                <div>
                    <flux:select wire:model="assignmentArea" label="Scanning Area" required>
                        @foreach ($scannerAreas as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="assignmentArea" />
                </div>
                <div class="flex items-center justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeAssignScannerModal">Cancel</flux:button>
                    <flux:button type="submit" variant="primary">Assign Scanner</flux:button>
                </div>
            </form>
        </div>
    </div>
</div>
