<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\StudentDutyAssignment;
use App\Models\StudentDutyBatch;
use App\Models\User;
use App\Services\StudentDutyAssignmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Student Duty Assignments')]
class StudentDutyAssignments extends Component
{
    use WithPagination;

    public string $academicTermId = '';

    public string $search = '';

    public array $batchDates = [
        1 => ['starts_on' => '', 'ends_on' => ''],
        2 => ['starts_on' => '', 'ends_on' => ''],
    ];

    public bool $showAssignmentModal = false;

    public string $studentId = '';

    public string $dutyType = 'regular_duty';

    public string $studentDutyBatchId = '';

    public string $paperReference = '';

    public string $startsOn = '';

    public string $endsOn = '';

    public string $notes = '';

    public function mount(): void
    {
        $this->authorizeManager();
        $this->academicTermId = (string) (AcademicTerm::activeId()
            ?? AcademicTerm::query()->orderByDesc('id')->value('id')
            ?? '');
        $this->loadBatchDates();
    }

    public function updatedAcademicTermId(): void
    {
        $this->resetPage();
        $this->closeAssignmentModal();
        $this->loadBatchDates();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDutyType(): void
    {
        $this->studentDutyBatchId = '';
        $this->paperReference = '';
        $this->startsOn = '';
        $this->endsOn = '';
    }

    public function render(): View
    {
        $this->authorizeManager();

        $termId = $this->academicTermId !== '' ? (int) $this->academicTermId : null;
        $actor = auth()->user();
        $canManageAllDepartments = $actor?->hasEffectivePermission('renewal.window.manage') ?? false;

        $students = User::query()
            ->select(['id', 'name', 'user_code', 'department_id', 'status'])
            ->with('department:id,name')
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', 'student'))
            ->when(
                $termId !== null,
                fn (Builder $query): Builder => $query
                    ->whereHas('academicTerms', fn (Builder $terms): Builder => $terms->whereKey($termId))
                    ->with(['studentDutyAssignments' => function (HasMany $assignments) use ($termId): void {
                        $assignments
                            ->where('academic_term_id', $termId)
                            ->with(['batch', 'assigner:id,name']);
                    }]),
                fn (Builder $query): Builder => $query->whereRaw('1 = 0'),
            )
            ->when(
                ! $canManageAllDepartments,
                fn (Builder $query): Builder => $query->where('department_id', $actor?->department_id),
            )
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $inner): void {
                    $inner
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.student-duty-assignments', [
            'students' => $students,
            'academicTerms' => AcademicTerm::query()
                ->orderByDesc('academic_year_start')
                ->orderByDesc('id')
                ->get(),
            'batches' => $termId === null
                ? collect()
                : StudentDutyBatch::query()->where('academic_term_id', $termId)->orderBy('batch_number')->get(),
            'selectedStudent' => $this->studentId !== '' ? $this->studentForSelectedTerm((int) $this->studentId) : null,
            'term' => $termId === null ? null : AcademicTerm::find($termId),
            'canManageAllDepartments' => $canManageAllDepartments,
        ]);
    }

    public function saveBatches(): void
    {
        $this->authorizeManager();

        $term = $this->selectedTerm();
        $validated = $this->validate([
            'batchDates.1.starts_on' => ['required', 'date'],
            'batchDates.1.ends_on' => ['required', 'date', 'after_or_equal:batchDates.1.starts_on'],
            'batchDates.2.starts_on' => ['required', 'date'],
            'batchDates.2.ends_on' => ['required', 'date', 'after_or_equal:batchDates.2.starts_on'],
        ]);

        app(StudentDutyAssignmentService::class)->saveBatches(
            $term,
            $validated['batchDates'],
            auth()->user(),
        );

        $this->dispatch('toast', message: 'Regular duty batches saved.', type: 'success');
        $this->loadBatchDates();
    }

    public function openAssignmentModal(int $studentId): void
    {
        $this->authorizeManager();
        $student = $this->studentForSelectedTerm($studentId);
        $assignment = StudentDutyAssignment::query()
            ->where('student_id', $student->id)
            ->where('academic_term_id', $this->selectedTerm()->id)
            ->first();

        if ($assignment?->duty_type === 'beadle') {
            $this->addError('studentId', 'Historical duty assignments are read-only.');

            return;
        }

        $this->studentId = (string) $student->id;
        $this->dutyType = $assignment?->duty_type ?? 'regular_duty';
        $this->studentDutyBatchId = (string) ($assignment?->student_duty_batch_id ?? '');
        $this->paperReference = (string) ($assignment?->paper_reference ?? '');
        $this->startsOn = $assignment?->starts_on?->toDateString() ?? '';
        $this->endsOn = $assignment?->ends_on?->toDateString() ?? '';
        $this->notes = (string) ($assignment?->notes ?? '');
        $this->resetValidation();
        $this->showAssignmentModal = true;
    }

    public function closeAssignmentModal(): void
    {
        $this->showAssignmentModal = false;
        $this->resetAssignmentForm();
        $this->resetValidation();
    }

    public function saveAssignment(): void
    {
        $this->authorizeManager();

        $term = $this->selectedTerm();
        $validated = $this->validate([
            'studentId' => ['required', 'integer'],
            'dutyType' => ['required', Rule::in(StudentDutyAssignment::TYPES)],
            'studentDutyBatchId' => [Rule::requiredIf($this->dutyType === 'regular_duty'), 'nullable', 'integer'],
            'paperReference' => [Rule::requiredIf($this->dutyType === 'advance_duty'), 'nullable', 'string', 'max:150'],
            'startsOn' => ['nullable', 'date'],
            'endsOn' => ['nullable', 'date', 'after_or_equal:startsOn'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = $this->studentForSelectedTerm((int) $validated['studentId']);
        $batch = $validated['studentDutyBatchId'] !== null && $validated['studentDutyBatchId'] !== ''
            ? StudentDutyBatch::query()
                ->where('academic_term_id', $term->id)
                ->find((int) $validated['studentDutyBatchId'])
            : null;

        if ($this->dutyType === 'regular_duty' && $batch === null) {
            $this->addError('studentDutyBatchId', 'Configure both regular duty batches before assigning a student.');

            return;
        }

        app(StudentDutyAssignmentService::class)->assign(
            $student,
            $term,
            $validated['dutyType'],
            $batch,
            $validated['paperReference'] ?? null,
            $validated['startsOn'] ?: null,
            $validated['endsOn'] ?: null,
            $validated['notes'] ?? null,
            auth()->user(),
        );

        $this->closeAssignmentModal();
        $this->dispatch('toast', message: 'Student duty assignment saved.', type: 'success');
    }

    private function authorizeManager(): void
    {
        $actor = auth()->user();

        abort_unless($actor !== null && (
            $actor->hasEffectivePermission('duty.schedules.manage.department')
            || $actor->hasEffectivePermission('renewal.window.manage')
        ), 403);
    }

    private function selectedTerm(): AcademicTerm
    {
        if ($this->academicTermId === '') {
            throw ValidationException::withMessages(['academicTermId' => 'Select an academic term.']);
        }

        return AcademicTerm::query()->findOrFail((int) $this->academicTermId);
    }

    private function studentForSelectedTerm(int $studentId): User
    {
        $term = $this->selectedTerm();
        $actor = auth()->user();
        $query = User::query()
            ->whereKey($studentId)
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', 'student'))
            ->whereHas('academicTerms', fn (Builder $terms): Builder => $terms->whereKey($term->id));

        if (! $actor->hasEffectivePermission('renewal.window.manage')) {
            $query->where('department_id', $actor->department_id);
        }

        return $query->firstOrFail();
    }

    private function loadBatchDates(): void
    {
        if ($this->academicTermId === '') {
            return;
        }

        $batches = StudentDutyBatch::query()
            ->where('academic_term_id', (int) $this->academicTermId)
            ->get()
            ->keyBy('batch_number');

        foreach ([1, 2] as $batchNumber) {
            $batch = $batches->get($batchNumber);
            $this->batchDates[$batchNumber] = [
                'starts_on' => $batch?->starts_on?->toDateString() ?? '',
                'ends_on' => $batch?->ends_on?->toDateString() ?? '',
            ];
        }
    }

    private function resetAssignmentForm(): void
    {
        $this->studentId = '';
        $this->dutyType = 'regular_duty';
        $this->studentDutyBatchId = '';
        $this->paperReference = '';
        $this->startsOn = '';
        $this->endsOn = '';
        $this->notes = '';
    }
}
