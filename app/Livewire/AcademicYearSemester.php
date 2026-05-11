<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Academic Terms')]
class AcademicYearSemester extends Component
{
    use WithPagination;

    public string $search = '';

    public int $perPage = 5;

    public bool $showTermModal = false;

    public bool $isEditing = false;

    public ?int $editingTermId = null;

    public ?int $academicYearStart = null;

    public ?int $academicYearEnd = null;

    public string $semester = '';

    public ?string $startsOn = null;

    public ?string $endsOn = null;

    public bool $setAsActive = false;

    /** @var array{active_term: string, attendance_logs: int, completed_logs: int, active_users: int} */
    public array $moduleStats = [
        'active_term' => 'No active term',
        'attendance_logs' => 0,
        'completed_logs' => 0,
        'active_users' => 0,
    ];

    public function mount(): void
    {
        $this->refreshModuleStats();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();

        $this->showTermModal = true;
        $this->isEditing = false;
    }

    public function openEditModal(int $termId): void
    {
        if (! Schema::hasTable('academic_terms')) {
            return;
        }

        $term = AcademicTerm::query()->findOrFail($termId);

        $this->editingTermId = $term->id;
        $this->isEditing = true;
        $this->showTermModal = true;

        $this->academicYearStart = $term->academic_year_start;
        $this->academicYearEnd = $term->academic_year_end;
        $this->semester = (string) $term->semester;
        $this->startsOn = $term->starts_on?->format('Y-m-d');
        $this->endsOn = $term->ends_on?->format('Y-m-d');
        $this->setAsActive = (bool) $term->is_active;
    }

    public function closeTermModal(): void
    {
        $this->showTermModal = false;
        $this->resetValidation();
    }

    public function saveTerm(bool $createAnother = false): void
    {
        if (! Schema::hasTable('academic_terms')) {
            return;
        }

        $validated = $this->validate($this->rules(), $this->messages());

        if (((int) $validated['academicYearEnd']) !== ((int) $validated['academicYearStart'] + 1)) {
            throw ValidationException::withMessages([
                'academicYearEnd' => 'Academic year end must be exactly start year + 1.',
            ]);
        }

        DB::transaction(function () use ($validated): void {
            $term = $this->editingTermId !== null
                ? AcademicTerm::query()->findOrFail($this->editingTermId)
                : new AcademicTerm;

            $term->fill([
                'academic_year_start' => (int) $validated['academicYearStart'],
                'academic_year_end' => (int) $validated['academicYearEnd'],
                'semester' => $validated['semester'],
                'starts_on' => $validated['startsOn'] ?: null,
                'ends_on' => $validated['endsOn'] ?: null,
                'is_active' => false,
            ]);

            $term->save();

            $shouldActivate = (bool) $validated['setAsActive']
                || ! AcademicTerm::query()->where('is_active', true)->where('id', '!=', $term->id)->exists();

            if ($shouldActivate) {
                AcademicTerm::query()->where('id', '!=', $term->id)->update(['is_active' => false]);
                $term->is_active = true;
                $term->save();
            }
        });

        $this->refreshModuleStats();

        if ($createAnother) {
            $this->resetForm();
            $this->showTermModal = true;
            $this->isEditing = false;

            return;
        }

        $this->closeTermModal();
    }

    public function setActiveTerm(int $termId): void
    {
        if (! Schema::hasTable('academic_terms')) {
            return;
        }

        DB::transaction(function () use ($termId): void {
            AcademicTerm::query()->update(['is_active' => false]);
            AcademicTerm::query()->whereKey($termId)->update(['is_active' => true]);
        });

        $this->refreshModuleStats();
    }

    public function deleteTerm(int $termId): void
    {
        if (! Schema::hasTable('academic_terms')) {
            return;
        }

        DB::transaction(function () use ($termId): void {
            $term = AcademicTerm::query()->findOrFail($termId);
            $wasActive = (bool) $term->is_active;

            $term->delete();

            if (! $wasActive) {
                return;
            }

            $replacement = AcademicTerm::query()
                ->orderByDesc('academic_year_start')
                ->orderByRaw("FIELD(semester, '1st Semester', '2nd Semester', 'Summer')")
                ->first();

            if ($replacement === null) {
                return;
            }

            AcademicTerm::query()->whereKey($replacement->id)->update(['is_active' => true]);
        });

        $this->refreshModuleStats();
        $this->resetPage();
    }

    public function refreshTermsRealtime(): void
    {
        $this->refreshModuleStats();
    }

    public function render()
    {
        return view('livewire.academic-year-semester', [
            'terms' => $this->termsPaginator(),
        ]);
    }

    private function termsPaginator(): LengthAwarePaginator
    {
        if (! Schema::hasTable('academic_terms')) {
            return new LengthAwarePaginator(
                items: collect(),
                total: 0,
                perPage: $this->perPage,
                currentPage: 1,
                options: [
                    'path' => request()->url(),
                    'query' => request()->query(),
                ],
            );
        }

        return $this->termsQuery()->paginate($this->perPage);
    }

    private function termsQuery(): Builder
    {
        return AcademicTerm::query()
            ->when(
                $this->search !== '',
                fn (Builder $query): Builder => $query->where(function (Builder $inner): void {
                    $inner
                        ->whereRaw("CONCAT(academic_year_start, '-', academic_year_end) LIKE ?", ['%'.$this->search.'%'])
                        ->orWhere('semester', 'like', '%'.$this->search.'%');
                }),
            )
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year_start')
            ->orderByRaw("FIELD(semester, '1st Semester', '2nd Semester', 'Summer')");
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'academicYearStart' => ['required', 'integer', 'between:2000,2100'],
            'academicYearEnd' => ['required', 'integer', 'between:2001,2101'],
            'semester' => [
                'required',
                Rule::in(['1st Semester', '2nd Semester', 'Summer']),
                Rule::unique('academic_terms', 'semester')
                    ->where(fn ($query) => $query
                        ->where('academic_year_start', $this->academicYearStart)
                        ->where('academic_year_end', $this->academicYearEnd))
                    ->ignore($this->editingTermId),
            ],
            'startsOn' => ['nullable', 'date'],
            'endsOn' => ['nullable', 'date', 'after_or_equal:startsOn'],
            'setAsActive' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'semester.unique' => 'This academic term already exists.',
            'endsOn.after_or_equal' => 'End date must be on or after start date.',
        ];
    }

    private function resetForm(): void
    {
        $this->resetValidation();

        $this->editingTermId = null;
        $this->isEditing = false;
        $this->academicYearStart = null;
        $this->academicYearEnd = null;
        $this->semester = '';
        $this->startsOn = null;
        $this->endsOn = null;
        $this->setAsActive = false;
    }

    private function refreshModuleStats(): void
    {
        if (! Schema::hasTable('academic_terms')) {
            $this->moduleStats = [
                'active_term' => 'No active term',
                'attendance_logs' => 0,
                'completed_logs' => 0,
                'active_users' => 0,
            ];

            return;
        }

        $activeTerm = AcademicTerm::query()->where('is_active', true)->first();

        if ($activeTerm === null) {
            $this->moduleStats = [
                'active_term' => 'No active term',
                'attendance_logs' => 0,
                'completed_logs' => 0,
                'active_users' => 0,
            ];

            return;
        }

        $attendanceLogs = 0;
        $completedLogs = 0;
        $activeUsers = 0;

        if (Schema::hasTable('attendance_logs')) {
            $attendanceLogs = (int) DB::table('attendance_logs')
                ->where('academic_term_id', $activeTerm->id)
                ->count();

            $completedLogs = (int) DB::table('attendance_logs')
                ->where('academic_term_id', $activeTerm->id)
                ->whereNotNull('time_out')
                ->count();

            $activeUsers = (int) DB::table('attendance_logs')
                ->where('academic_term_id', $activeTerm->id)
                ->distinct('user_id')
                ->count('user_id');
        }

        $this->moduleStats = [
            'active_term' => sprintf('AY %d-%d - %s', $activeTerm->academic_year_start, $activeTerm->academic_year_end, $activeTerm->semester),
            'attendance_logs' => $attendanceLogs,
            'completed_logs' => $completedLogs,
            'active_users' => $activeUsers,
        ];
    }
}
