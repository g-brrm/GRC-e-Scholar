<div
    x-data="{ showAssignmentModal: $wire.entangle('showAssignmentModal') }"
    class="admin-page"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Scholarship</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">Student Duty Assignments</span>
    </div>

    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading level="1" size="xl">Student Duty Assignments</flux:heading>
            <flux:subheading>Assign one duty track per scholar for the selected academic term.</flux:subheading>
        </div>
        <flux:select wire:model.change="academicTermId" label="Academic term" class="w-full sm:min-w-56 sm:w-auto">
            <option value="">Select a term</option>
            @foreach ($academicTerms as $academicTerm)
                <option value="{{ $academicTerm->id }}">{{ $academicTerm->label }}</option>
            @endforeach
        </flux:select>
    </header>

    <flux:separator variant="subtle" />

    <section class="admin-card admin-card-pad space-y-4">
        <div>
            <flux:heading level="2" size="lg">Regular duty batches</flux:heading>
            <flux:subheading>Set the two date ranges before assigning Regular Duty students.</flux:subheading>
        </div>

        <form wire:submit="saveBatches" class="grid gap-4 md:grid-cols-2">
            @foreach ([1, 2] as $batchNumber)
                <fieldset class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <legend class="px-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">Batch {{ $batchNumber }}</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <flux:input type="date" wire:model="batchDates.{{ $batchNumber }}.starts_on" label="Start date" required />
                        <flux:input type="date" wire:model="batchDates.{{ $batchNumber }}.ends_on" label="End date" required />
                    </div>
                    @error("batchDates.{$batchNumber}.starts_on") <flux:error name="batchDates.{{ $batchNumber }}.starts_on" /> @enderror
                    @error("batchDates.{$batchNumber}.ends_on") <flux:error name="batchDates.{{ $batchNumber }}.ends_on" /> @enderror
                </fieldset>
            @endforeach
            @error('batchDates') <flux:error name="batchDates" /> @enderror
            <div class="flex justify-end md:col-span-2">
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveBatches" :disabled="$term === null">
                    Save batch dates
                </flux:button>
            </div>
        </form>
    </section>

    <section class="admin-card admin-table-panel">
        <header class="admin-card-head flex flex-wrap items-end justify-between gap-3">
            <div>
                <flux:heading level="2" size="lg">Scholar assignments</flux:heading>
                <flux:subheading>Advance Duty requires the reference number from the department paper. Assignment changes are locked after a duty record is logged.</flux:subheading>
            </div>
            <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
                <flux:input wire:model.live.debounce.300ms="search" label="Search student" placeholder="Name or student ID" class="sm:min-w-64" />
            </div>
        </header>

        <div class="overflow-x-auto scrollbar-hide">
            <flux:table class="min-w-[780px] text-sm">
                <flux:table.columns>
                    <flux:table.column>Student</flux:table.column>
                    <flux:table.column>Department</flux:table.column>
                    <flux:table.column>Assigned duty</flux:table.column>
                    <flux:table.column>Schedule / reference</flux:table.column>
                    <flux:table.column data-col="actions">Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($students as $student)
                        @php($assignment = $student->studentDutyAssignments->first())
                        <flux:table.row wire:key="student-duty-assignment-{{ $student->id }}">
                            <flux:table.cell>
                                <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $student->name }}</span>
                                <span class="block text-xs text-zinc-500">{{ $student->user_code }}</span>
                            </flux:table.cell>
                            <flux:table.cell>{{ $student->department?->name ?? '—' }}</flux:table.cell>
                            <flux:table.cell>
                                @if ($assignment)
                                    <flux:badge color="{{ $assignment->duty_type === 'regular_duty' ? 'blue' : ($assignment->duty_type === 'advance_duty' ? 'amber' : 'zinc') }}" size="sm">{{ $assignment->duty_type === 'beadle' ? 'Historical duty' : $assignment->label() }}</flux:badge>
                                @else
                                    <flux:badge color="zinc" size="sm">Not assigned</flux:badge>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                @if ($assignment?->duty_type === 'regular_duty')
                                    {{ $assignment->batch?->label() ?? 'Batch not set' }}
                                    <span class="block text-xs text-zinc-500">{{ $assignment->batch?->starts_on?->format('M d, Y') }} – {{ $assignment->batch?->ends_on?->format('M d, Y') }}</span>
                                @elseif ($assignment?->duty_type === 'advance_duty')
                                    Paper {{ $assignment->paper_reference }}
                                    @if ($assignment->starts_on || $assignment->ends_on)
                                        <span class="block text-xs text-zinc-500">{{ $assignment->starts_on?->format('M d, Y') ?? '—' }} – {{ $assignment->ends_on?->format('M d, Y') ?? '—' }}</span>
                                    @endif
                                @elseif ($assignment?->duty_type === 'beadle')
                                    Historical record
                                @else
                                    —
                                @endif
                            </flux:table.cell>
                            <flux:table.cell data-col="actions" class="text-right">
                                @if ($assignment?->duty_type === 'beadle')
                                    <span class="text-xs text-zinc-500">Historical record</span>
                                @else
                                    <flux:button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        icon="pencil-square"
                                        wire:click="openAssignmentModal({{ $student->id }})"
                                        x-on:click="showAssignmentModal = true"
                                    >
                                        {{ $assignment ? 'Update assignment' : 'Assign duty' }}
                                    </flux:button>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-0">
                                <x-attendance-empty-state icon="users" title="No active students found for this term and department." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination :paginator="$students" class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800" />
    </section>

    <div x-show="showAssignmentModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Assign student duty">
        <div class="grc-modal-shell w-full max-w-xl" x-on:click.stop>
            <flux:heading level="2" size="lg">Assign duty track</flux:heading>
            <flux:subheading class="mt-1">{{ $selectedStudent?->name }} · {{ $term?->label }}</flux:subheading>

            <form wire:submit="saveAssignment" class="mt-6 space-y-4">
                <flux:select wire:model.live="dutyType" label="Duty type" required>
                    <option value="regular_duty">Regular Duty</option>
                    <option value="advance_duty">Advance Duty</option>
                </flux:select>

                @if ($dutyType === 'regular_duty')
                    <flux:select wire:model="studentDutyBatchId" label="Regular duty batch" required>
                        <option value="">Select a configured batch</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}">{{ $batch->label() }} · {{ $batch->starts_on->format('M d') }}–{{ $batch->ends_on->format('M d, Y') }}</option>
                        @endforeach
                    </flux:select>
                    @if ($batches->count() < 2)
                        <p class="text-sm text-amber-700 dark:text-amber-300">Configure both batch date ranges before assigning Regular Duty.</p>
                    @endif
                    @error('studentDutyBatchId') <flux:error name="studentDutyBatchId" /> @enderror
                @elseif ($dutyType === 'advance_duty')
                    <flux:input wire:model="paperReference" label="Department paper reference" placeholder="e.g. ADV-2026-014" required />
                    <div class="grid gap-3 sm:grid-cols-2">
                        <flux:input type="date" wire:model="startsOn" label="Duty start date" />
                        <flux:input type="date" wire:model="endsOn" label="Duty end date" />
                    </div>
                    @error('paperReference') <flux:error name="paperReference" /> @enderror
                @endif

                <flux:textarea wire:model="notes" label="Notes" rows="3" />
                @error('dutyType') <flux:error name="dutyType" /> @enderror
                @error('endsOn') <flux:error name="endsOn" /> @enderror
                @error('notes') <flux:error name="notes" /> @enderror

                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeAssignmentModal" x-on:click="showAssignmentModal = false">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveAssignment">Save assignment</flux:button>
                </div>
            </form>
        </div>
    </div>
</div>
