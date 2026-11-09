<div
    x-data="{
        showModal: $wire.entangle('showModal'),
        showAssignmentModal: $wire.entangle('showAssignmentModal'),
    }"
    class="admin-page"
>
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Attendance</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">Duty Schedules</span>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading>Duty Schedules</flux:heading>
            <flux:subheading>
                @if ($isStaff)
                    Assign employees and monitor planned scholar duty across departments.
                @elseif ($isDepartmentManager)
                    Assign employees and manage planned scholar duty within your department.
                @else
                    Create and monitor your assigned scholar duty shifts.
                @endif
            </flux:subheading>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($canAssignEmployees)
                <flux:button type="button" variant="outline" icon="user-plus" wire:click="openAssignmentModal" x-on:click="showAssignmentModal = true">Assign employee</flux:button>
            @endif
            <flux:button type="button" variant="primary" icon="plus" wire:click="openCreateModal" x-on:click="showModal = true">Add duty schedule</flux:button>
        </div>
    </div>

    @if ($isDepartmentManager && $currentDepartmentId === '')
        <div role="alert" class="rounded-xl border border-amber-500/30 bg-amber-500/5 p-4 text-sm text-amber-800 dark:text-amber-200">
            Your account has no department assigned. Ask an administrator to assign one before managing duty schedules.
        </div>
    @endif

    <flux:separator class="mb-6" />

    @if ($canAssignEmployees)
        <section class="admin-card admin-table-panel">
            <div class="admin-card-head">
                <div>
                    <flux:heading size="lg">Active department assignments</flux:heading>
                    <flux:subheading>
                        {{ $isDepartmentManager ? 'Manage employee assignments for your department.' : 'Assignments control which departments an employee may schedule.' }}
                    </flux:subheading>
                </div>
            </div>
            <div class="overflow-x-auto">
                <flux:table class="min-w-[620px]">
                    <flux:table.columns>
                        <flux:table.column>Employee</flux:table.column>
                        <flux:table.column>Department</flux:table.column>
                        <flux:table.column>Assigned</flux:table.column>
                        <flux:table.column />
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($assignments as $assignment)
                            <flux:table.row wire:key="duty-assignment-{{ $assignment->id }}">
                                <flux:table.cell class="font-semibold">{{ $assignment->user?->name }} <span class="text-xs text-zinc-500">{{ $assignment->user?->user_code }}</span></flux:table.cell>
                                <flux:table.cell>{{ $assignment->department?->name ?? '—' }}</flux:table.cell>
                                <flux:table.cell>{{ $assignment->created_at?->format('M d, Y') ?? '—' }}</flux:table.cell>
                                <flux:table.cell class="text-right"><flux:button type="button" size="xs" variant="danger" wire:click="revokeAssignment({{ $assignment->id }})">Revoke</flux:button></flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="4" class="py-0">
                                    <x-attendance-empty-state icon="users" title="No active department assignments." />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>
        </section>
    @endif

    <section class="admin-card admin-table-panel">
        <div class="admin-card-head">
            <div>
                <flux:heading size="lg">Planned duty shifts</flux:heading>
                <flux:subheading>Scheduled time is planning data only; completed Gratis hours still come from verified scans.</flux:subheading>
            </div>
        </div>
        <div class="overflow-x-auto">
            <flux:table class="min-w-[900px]">
                <flux:table.columns>
                    <flux:table.column>Student</flux:table.column>
                    @if ($canAssignEmployees)<flux:table.column>Employee</flux:table.column>@endif
                    <flux:table.column>Department</flux:table.column>
                    <flux:table.column>Term</flux:table.column>
                    <flux:table.column>Shift</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column />
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($schedules as $schedule)
                        <flux:table.row wire:key="duty-schedule-{{ $schedule->id }}">
                            <flux:table.cell class="font-semibold">{{ $schedule->student?->name }} <span class="text-xs text-zinc-500">{{ $schedule->student?->user_code }}</span></flux:table.cell>
                            @if ($canAssignEmployees)<flux:table.cell>{{ $schedule->employee?->name }}</flux:table.cell>@endif
                            <flux:table.cell>{{ $schedule->department?->name ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $schedule->academicTerm?->label ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $schedule->starts_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A') }} – {{ $schedule->ends_at?->setTimezone('Asia/Manila')->format('h:i A') }}</flux:table.cell>
                            <flux:table.cell><flux:badge size="sm" :color="$schedule->status === 'scheduled' ? 'blue' : 'zinc'">{{ str($schedule->status)->replace('_', ' ')->title() }}</flux:badge></flux:table.cell>
                            <flux:table.cell class="text-right">
                                @if ($schedule->status === 'scheduled')
                                    <flux:button type="button" size="xs" variant="danger" wire:click="cancelSchedule({{ $schedule->id }})">Cancel</flux:button>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="{{ $canAssignEmployees ? 7 : 6 }}" class="py-0">
                                <x-attendance-empty-state icon="calendar-days" title="No duty schedules found." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
        <x-attendance-pagination :paginator="$schedules" />
    </section>

    <div x-show="showAssignmentModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Assign employee department">
        <div class="grc-modal-shell w-full max-w-xl" x-on:click.stop>
            <flux:heading size="lg">Assign employee to department</flux:heading>
            <flux:subheading class="mt-1">The assignment authorizes duty scheduling for students in that department.</flux:subheading>
            <form wire:submit="assignEmployee" class="mt-6 space-y-5">
                <flux:select wire:model="assignmentEmployeeId" label="Employee" required>
                    <option value="">Select an employee</option>
                    @foreach ($assignableEmployees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->name }} · {{ $employee->user_code }}</option>
                    @endforeach
                </flux:select>
                @if ($assignableEmployees->isEmpty())
                    <p class="-mt-3 text-sm text-amber-700 dark:text-amber-300">No active employees are available in this department.</p>
                @endif
                <flux:select wire:model="assignmentDepartmentId" label="Department" required>
                    <option value="">Select a department</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </flux:select>
                @error('assignmentEmployeeId') <flux:error name="assignmentEmployeeId" /> @enderror
                @error('assignmentDepartmentId') <flux:error name="assignmentDepartmentId" /> @enderror
                @error('employee') <flux:error name="employee" /> @enderror
                @error('department') <flux:error name="department" /> @enderror
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeAssignmentModal" x-on:click="showAssignmentModal = false">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="assignEmployee">Save assignment</flux:button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Create duty schedule">
        <div class="grc-modal-shell w-full max-w-2xl" x-on:click.stop>
            <flux:heading size="lg">Create duty schedule</flux:heading>
            <flux:subheading class="mt-1">This planned shift does not credit Gratis hours until the student is actually scanned.</flux:subheading>
            <form wire:submit="save" class="mt-6 space-y-5">
                <flux:select wire:model="academicTermId" label="Academic term" required>
                    <option value="">Select a term</option>
                    @foreach ($academicTerms as $term)
                        <option value="{{ $term->id }}">{{ $term->label }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="studentId" label="Student" required :disabled="$students->isEmpty()">
                    <option value="">{{ $academicTermId === '' ? 'Select an academic term first' : 'Select an enrolled student' }}</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->name }} · {{ $student->user_code }}</option>
                    @endforeach
                </flux:select>
                @error('studentId') <flux:error name="studentId" /> @enderror
                @error('student') <flux:error name="student" /> @enderror
                @error('department') <flux:error name="department" /> @enderror
                @if ($academicTermId !== '' && $students->isEmpty())
                    <p class="-mt-3 text-sm text-amber-700 dark:text-amber-300">No active students are enrolled in this term for the available department scope.</p>
                @endif
                @if ($canAssignEmployees)
                    <flux:select wire:model="employeeId" label="Assigned employee" required :disabled="$employees->isEmpty()">
                        <option value="">{{ $studentId === '' ? 'Select a student first' : 'Select an assigned employee' }}</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->name }} · {{ $employee->user_code }}</option>
                        @endforeach
                    </flux:select>
                    @if ($studentId !== '' && $employees->isEmpty())
                        <p class="-mt-3 text-sm text-amber-700 dark:text-amber-300">No active employee is assigned to the student’s department. Assign one before scheduling this shift.</p>
                    @endif
                @endif
                @error('employeeId') <flux:error name="employeeId" /> @enderror
                @error('employee') <flux:error name="employee" /> @enderror
                @error('academicTermId') <flux:error name="academicTermId" /> @enderror
                @error('academic_term_id') <flux:error name="academic_term_id" /> @enderror
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input type="datetime-local" wire:model="startsAt" label="Starts at (Manila)" required />
                    <flux:input type="datetime-local" wire:model="endsAt" label="Ends at (Manila)" required />
                </div>
                @error('starts_at') <flux:error name="starts_at" /> @enderror
                @error('ends_at') <flux:error name="ends_at" /> @enderror
                <flux:textarea wire:model="notes" label="Notes" rows="3" />
                @error('startsAt') <flux:error name="startsAt" /> @enderror
                @error('endsAt') <flux:error name="endsAt" /> @enderror
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeModal" x-on:click="showModal = false">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">Create schedule</flux:button>
                </div>
            </form>
        </div>
    </div>
</div>
