<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Models\AcademicTerm;
use App\Services\SecurityAuditService;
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
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use WithPagination;

    public string $activeTab = 'terms';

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

    public bool $showDeleteTermModal = false;

    public ?int $pendingDeleteTermId = null;

    public bool $selectPage = false;

    /** @var array<int, int> */
    public array $selectedTermIds = [];

    public bool $showDeleteSelectedTermsModal = false;

    /** @var array{active_term: string, attendance_logs: int, completed_logs: int, active_users: int} */
    public array $moduleStats = [
        'active_term' => 'No active term',
        'attendance_logs' => 0,
        'completed_logs' => 0,
        'active_users' => 0,
    ];

    public function mount(): void
    {
        $this->ensureAcademicTermsAccess();
        $tab = (string) request()->query('tab', 'terms');
        if (in_array($tab, ['terms', 'updating-periods', 'renewal-windows'], true)) {
            $this->activeTab = in_array($tab, ['updating-periods', 'renewal-windows'], true)
                && ! auth()->user()?->hasEffectivePermission('renewal.window.manage')
                ? 'terms'
                : $tab;
        }
        $this->resetModalState();
    }

    public function setActiveTab(string $tab): void
    {
        if (in_array($tab, ['terms', 'updating-periods', 'renewal-windows'], true)) {
            if (in_array($tab, ['updating-periods', 'renewal-windows'], true)) {
                abort_unless(auth()->user()?->hasEffectivePermission('renewal.window.manage'), 403);
            }

            $this->activeTab = $tab;
        }
    }

    public function updatedSearch(): void
    {
        $this->selectedTermIds = [];
        $this->selectPage = false;
        $this->resetPage();
    }

    public function updatedSelectPage(bool $selected): void
    {
        $this->selectPage = $selected;

        if (! $selected) {
            $this->selectedTermIds = [];

            return;
        }

        $this->selectedTermIds = collect($this->termsPaginator()->items())
            ->reject(static fn (AcademicTerm $term): bool => (bool) $term->is_active)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function updatedSelectedTermIds(): void
    {
        $selectableIds = collect($this->termsPaginator()->items())
            ->reject(static fn (AcademicTerm $term): bool => (bool) $term->is_active)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $this->selectedTermIds = array_values(array_intersect(
            array_map('intval', $this->selectedTermIds),
            $selectableIds,
        ));
        $this->selectPage = $selectableIds !== [] && count($this->selectedTermIds) === count($selectableIds);
    }

    public function confirmDeleteSelectedTerms(): void
    {
        $this->ensureAcademicTermsAccess();

        if ($this->selectedTermIds === []) {
            $this->addError('term', 'Select at least one inactive academic term.');

            return;
        }

        $this->showOnlyModal('showDeleteSelectedTermsModal');
    }

    public function cancelDeleteSelectedTerms(): void
    {
        $this->showDeleteSelectedTermsModal = false;
    }

    public function proceedDeleteSelectedTerms(): void
    {
        $this->ensureAcademicTermsAccess();

        if (! $this->hasAcademicTermsTable()) {
            $this->cancelDeleteSelectedTerms();

            return;
        }

        $ids = collect($this->selectedTermIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();

        $deleted = 0;
        DB::transaction(function () use ($ids, &$deleted): void {
            $terms = AcademicTerm::query()
                ->whereIn('id', $ids)
                ->where('is_active', false)
                ->lockForUpdate()
                ->get();

            foreach ($terms as $term) {
                $deleted += AcademicTerm::query()
                    ->whereKey($term->getKey())
                    ->where('is_active', false)
                    ->delete();
            }
        });

        $this->cancelDeleteSelectedTerms();
        $this->selectedTermIds = [];
        $this->selectPage = false;
        $this->resetPage();
        $this->dispatch('toast', message: "{$deleted} academic term(s) deleted.", type: 'success');
    }

    public function openCreateModal(): void
    {
        $this->ensureAcademicTermsAccess();
        $this->resetModalState();
        $this->resetForm();

        $this->showOnlyModal('showTermModal');
        $this->isEditing = false;
    }

    public function openEditModal(int $termId): void
    {
        $this->ensureAcademicTermsAccess();

        if (! $this->hasAcademicTermsTable()) {
            return;
        }

        $this->resetModalState();

        $term = AcademicTerm::query()->findOrFail($termId);

        $this->editingTermId = $term->id;
        $this->isEditing = true;
        $this->showOnlyModal('showTermModal');

        $this->academicYearStart = $term->academic_year_start;
        $this->academicYearEnd = $term->academic_year_end;
        $this->semester = (string) $term->semester;
        $this->startsOn = $term->starts_on?->format('Y-m-d');
        $this->endsOn = $term->ends_on?->format('Y-m-d');
        $this->setAsActive = (bool) $term->is_active;
    }

    public function closeTermModal(): void
    {
        $this->ensureAcademicTermsAccess();
        $this->showTermModal = false;
        $this->editingTermId = null;
        $this->isEditing = false;
        $this->resetValidation();
    }

    public function saveTerm(bool $createAnother = false): void
    {
        $this->ensureAcademicTermsAccess();

        if (! $this->hasAcademicTermsTable()) {
            return;
        }

        $validated = $this->validate($this->rules(), $this->validationMessages());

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

        if ($createAnother) {
            $this->cancelDeleteTerm();
            $this->resetForm();
            $this->showOnlyModal('showTermModal');
            $this->isEditing = false;

            return;
        }

        $this->closeTermModal();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveTermPayload(array $payload, bool $createAnother = false): void
    {
        $this->ensureAcademicTermsAccess();

        $termId = (int) ($payload['id'] ?? 0);

        $this->editingTermId = $termId > 0 ? $termId : null;
        $this->isEditing = $this->editingTermId !== null;
        $this->academicYearStart = filled($payload['academicYearStart'] ?? null) ? (int) $payload['academicYearStart'] : null;
        $this->academicYearEnd = filled($payload['academicYearEnd'] ?? null) ? (int) $payload['academicYearEnd'] : null;
        $this->semester = (string) ($payload['semester'] ?? '');
        $this->startsOn = filled($payload['startsOn'] ?? null) ? (string) $payload['startsOn'] : null;
        $this->endsOn = filled($payload['endsOn'] ?? null) ? (string) $payload['endsOn'] : null;
        $this->setAsActive = (bool) ($payload['setAsActive'] ?? false);

        $this->showOnlyModal('showTermModal');
        $this->saveTerm($createAnother);
    }

    public bool $showActivateTermModal = false;

    public ?int $pendingActivateTermId = null;

    public string $pendingActivateTermLabel = '';

    public function confirmActivateTerm(int $termId): void
    {
        $this->ensureAcademicTermsAccess();
        $term = AcademicTerm::query()->findOrFail($termId);
        $this->pendingActivateTermId = $term->id;
        $this->pendingActivateTermLabel = sprintf('AY %d-%d · %s', $term->academic_year_start, $term->academic_year_end, $term->semester);
        $this->showActivateTermModal = true;
    }

    public function cancelActivateTerm(): void
    {
        $this->showActivateTermModal = false;
        $this->pendingActivateTermId = null;
        $this->pendingActivateTermLabel = '';
    }

    public function proceedActivateTerm(): void
    {
        if ($this->pendingActivateTermId !== null) {
            try {
                $this->setActiveTerm($this->pendingActivateTermId);
                $this->dispatch('toast', message: "Active academic term switched to {$this->pendingActivateTermLabel}.", type: 'success');
            } catch (ValidationException $exception) {
                $message = collect($exception->errors())->flatten()->first() ?? 'Unable to activate academic term.';
                $this->dispatch('toast', message: (string) $message, type: 'warning');
            }
        }

        $this->cancelActivateTerm();
    }

    public function setActiveTerm(int $termId): void
    {
        $this->ensureAcademicTermsAccess();

        if (! $this->hasAcademicTermsTable()) {
            return;
        }

        DB::transaction(function () use ($termId): void {
            $term = AcademicTerm::query()->findOrFail($termId);

            if ((bool) $term->is_active) {
                return;
            }

            if ($term->ends_on !== null && $term->ends_on->lt(today())) {
                throw ValidationException::withMessages([
                    'term' => 'An expired academic term cannot be set as active. Extend its end date first.',
                ]);
            }

            AcademicTerm::query()->update(['is_active' => false]);
            AcademicTerm::query()->whereKey($term->id)->update(['is_active' => true]);

            app(SecurityAuditService::class)->record(
                'academic_terms',
                'academic_term_activated',
                auth()->user(),
                $term,
                ['label' => $term->label],
            );
        });

    }

    public function deleteTerm(int $termId): void
    {
        $this->ensureAcademicTermsAccess();

        if (! $this->hasAcademicTermsTable()) {
            return;
        }

        DB::transaction(function () use ($termId): void {
            $term = $this->inactiveTermForDeletion($termId, lockForUpdate: true);
            $deleted = AcademicTerm::query()
                ->whereKey($term->getKey())
                ->where('is_active', false)
                ->delete();

            if ($deleted !== 1) {
                throw ValidationException::withMessages([
                    'term' => 'Active academic term cannot be deleted.',
                ]);
            }
        });

        $this->resetPage();
    }

    public function confirmDeleteTerm(int $termId): void
    {
        $this->ensureAcademicTermsAccess();

        if (! $this->hasAcademicTermsTable()) {
            return;
        }

        $this->inactiveTermForDeletion($termId);
        $this->showTermModal = false;
        $this->resetValidation();
        $this->pendingDeleteTermId = $termId;
        $this->showOnlyModal('showDeleteTermModal');
    }

    public function cancelDeleteTerm(): void
    {
        $this->showDeleteTermModal = false;
        $this->pendingDeleteTermId = null;
    }

    public function proceedDeleteTerm(): void
    {
        $this->ensureAcademicTermsAccess();

        if ($this->pendingDeleteTermId !== null) {
            $this->deleteTerm($this->pendingDeleteTermId);
        }

        $this->cancelDeleteTerm();
    }

    public function render()
    {
        return view('livewire.academic-year-semester', [
            'terms' => $this->termsPaginator(),
        ]);
    }

    private function termsPaginator(): LengthAwarePaginator
    {
        if (! $this->hasAcademicTermsTable()) {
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
            ->orderByRaw("
                CASE semester
                    WHEN '1st Semester' THEN 1
                    WHEN '2nd Semester' THEN 2
                    WHEN 'Summer' THEN 3
                    ELSE 4
                END
            ");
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
    private function validationMessages(): array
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
        $this->setAsActive = $this->hasAcademicTermsTable()
            ? ! AcademicTerm::query()->where('is_active', true)->exists()
            : false;
    }

    private function refreshModuleStats(): void
    {
        // Kept for backward compatibility; stats are not rendered in the current UI.
    }

    private function resetModalState(): void
    {
        $this->showTermModal = false;
        $this->showDeleteTermModal = false;
        $this->pendingDeleteTermId = null;
    }

    private function inactiveTermForDeletion(int $termId, bool $lockForUpdate = false): AcademicTerm
    {
        $query = AcademicTerm::query();

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $term = $query->findOrFail($termId);

        if ((bool) $term->is_active) {
            throw ValidationException::withMessages([
                'term' => 'Active academic term cannot be deleted.',
            ]);
        }

        return $term;
    }

    private function hasAcademicTermsTable(): bool
    {
        return Schema::hasTable('academic_terms');
    }

    private function ensureAcademicTermsAccess(): void
    {
        $user = auth()->user();

        abort_unless(
            $user?->hasAnyRole(['superadmin', 'admin'])
                || $user?->can('academic_terms.manage'),
            403
        );
    }
}
