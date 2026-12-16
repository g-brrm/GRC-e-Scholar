<div
    x-data="{
        showSessionModal: $wire.entangle('showSessionModal'),
        showScannerModal: $wire.entangle('showScannerModal'),
    }"
    class="admin-page"
>
    @unless ($embedded)
        <div class="flex items-center gap-2 text-sm text-zinc-400">
            <span>Scholarship</span>
            <flux:icon.chevron-right class="size-4" />
            <span class="text-zinc-900 dark:text-zinc-100">Attendance Sessions</span>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading>Attendance Sessions</flux:heading>
                <flux:subheading>Create scoped Caregroup and Fellowship terminals using the existing student QR identity.</flux:subheading>
            </div>
            <flux:button type="button" variant="primary" icon="plus" wire:click="openSessionModal" x-on:click="showSessionModal = true">
                Add session
            </flux:button>
        </div>

        <flux:separator class="mb-6" />
    @else
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="lg">Attendance sessions</flux:heading>
                <flux:subheading>Only assigned scanners can scan inside an open session. Session scans never write Gratis hours.</flux:subheading>
            </div>
            <flux:button type="button" size="sm" variant="primary" icon="plus" wire:click="openSessionModal" x-on:click="showSessionModal = true">
                Add session
            </flux:button>
        </div>
    @endunless

    <section @class(['admin-card admin-table-panel', 'mt-4' => $embedded])>
        <div class="admin-card-head">
            <div>
                <flux:heading size="lg">Configured sessions</flux:heading>
                <flux:subheading>Only assigned scanners can use an open session. Session scans never write Gratis hours.</flux:subheading>
            </div>
        </div>
        <div class="overflow-x-auto">
            <flux:table class="min-w-[980px]">
                <flux:table.columns>
                    <flux:table.column>Context</flux:table.column>
                    <flux:table.column>Session</flux:table.column>
                    <flux:table.column>Term</flux:table.column>
                    <flux:table.column>Window</flux:table.column>
                    <flux:table.column>Scanners</flux:table.column>
                    <flux:table.column>Scans</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column data-col="actions">Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($sessions as $session)
                        <flux:table.row wire:key="scholarship-attendance-session-{{ $session->id }}">
                            <flux:table.cell><flux:badge size="sm" :color="$session->context === 'caregroup' ? 'rose' : 'blue'">{{ str($session->context)->title() }}</flux:badge></flux:table.cell>
                            <flux:table.cell>
                                <div class="font-semibold">{{ $session->title }}</div>
                                <div class="text-xs text-zinc-500">{{ $session->meeting_date?->format('M d, Y') ?? 'No meeting date' }}</div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $session->academicTerm?->label ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                {{ $session->opens_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A') }} – {{ $session->closes_at?->setTimezone('Asia/Manila')->format('h:i A') }}
                            </flux:table.cell>
                            @php($scannerNames = $session->scanners->map(fn ($scanner) => $scanner->user?->name)->filter()->implode(', '))
                            <flux:table.cell>
                                <span class="block max-w-[18rem] truncate" title="{{ $scannerNames ?: 'None assigned' }}">{{ $scannerNames ?: 'None assigned' }}</span>
                            </flux:table.cell>
                            <flux:table.cell>{{ $session->attendances_count }}</flux:table.cell>
                            <flux:table.cell><flux:badge size="sm" :color="$session->status === 'open' ? 'green' : 'zinc'">{{ str($session->status)->title() }}</flux:badge></flux:table.cell>
                            <flux:table.cell data-col="actions" class="text-right">
                                <div class="flex justify-end gap-2">
                                    @if ($session->status === 'open')
                                        <flux:button type="button" size="xs" variant="outline" wire:click="openScannerModal({{ $session->id }})" x-on:click="showScannerModal = true">Assign scanner</flux:button>
                                        <flux:button type="button" size="xs" variant="danger" wire:click="closeAttendanceSession({{ $session->id }})">Close</flux:button>
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-0">
                                <x-attendance-empty-state
                                    icon="calendar-days"
                                    title="No attendance sessions configured."
                                />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
        <x-attendance-pagination :paginator="$sessions" />
    </section>

    <div x-show="showSessionModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Create scholarship attendance session">
        <div class="grc-modal-shell w-full max-w-2xl" x-on:click.stop>
            <flux:heading size="lg">Create attendance session</flux:heading>
            <flux:subheading class="mt-1">Choose one context. The same student QR is resolved, but records stay in that context only.</flux:subheading>
            <form wire:submit="save" class="mt-6 space-y-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model.live="context" label="Context" required>
                        <option value="caregroup">Caregroup</option>
                        <option value="fellowship">Fellowship</option>
                    </flux:select>
                    <flux:select wire:model="academicTermId" label="Academic term" required>
                        <option value="">Select a term</option>
                        @foreach ($academicTerms as $term)
                            <option value="{{ $term->id }}">{{ $term->label }}</option>
                        @endforeach
                    </flux:select>
                </div>
                @if ($context === 'fellowship')
                    <flux:select wire:model="fellowshipScheduleId" label="Fellowship schedule" required>
                        <option value="">Select a Fellowship schedule</option>
                        @foreach ($fellowshipSchedules as $schedule)
                            <option value="{{ $schedule->id }}">{{ $schedule->title }} · {{ $schedule->academicTerm?->label }} · {{ $schedule->scheduled_date?->format('M d, Y') }}</option>
                        @endforeach
                    </flux:select>
                @endif
                <flux:input wire:model="title" label="Session title" placeholder="Caregroup November 10" required />
                <flux:input type="date" wire:model="meetingDate" label="Meeting date" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input type="datetime-local" wire:model="opensAt" label="Opens at (Manila)" required />
                    <flux:input type="datetime-local" wire:model="closesAt" label="Closes at (Manila)" required />
                </div>
                @error('context') <flux:error name="context" /> @enderror
                @error('academicTermId') <flux:error name="academicTermId" /> @enderror
                @error('fellowshipScheduleId') <flux:error name="fellowshipScheduleId" /> @enderror
                @error('closesAt') <flux:error name="closesAt" /> @enderror
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeSessionModal" x-on:click="showSessionModal = false">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">Create session</flux:button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showScannerModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Assign scholarship attendance scanner">
        <div class="grc-modal-shell w-full max-w-xl" x-on:click.stop>
            <flux:heading size="lg">Assign session scanner</flux:heading>
            <flux:subheading class="mt-1">Only active Cell Leaders, Pastors, Employees, or scholarship staff may be assigned.</flux:subheading>
            <form wire:submit="assignScanner" class="mt-6 space-y-5">
                <flux:select wire:model="scannerId" label="Scanner" required>
                    <option value="">Select a scanner</option>
                    @foreach ($scanners as $scanner)
                        <option value="{{ $scanner->id }}">{{ $scanner->name }} · {{ $scanner->user_code }}</option>
                    @endforeach
                </flux:select>
                @error('scannerId') <flux:error name="scannerId" /> @enderror
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeScannerModal" x-on:click="showScannerModal = false">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="assignScanner">Assign scanner</flux:button>
                </div>
            </form>
        </div>
    </div>
</div>
