<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Models\AcademicTerm;
use App\Models\RenewalWindow;
use App\Services\ScholarshipApplicationService;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Renewal Windows')]
class RenewalWindows extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use WithPagination;

    public bool $showModal = false;

    public bool $isEditing = false;

    public ?int $editingWindowId = null;

    public string $academicTermId = '';

    public string $opensAt = '';

    public string $closesAt = '';

    public bool $isActive = true;

    public bool $showDeleteModal = false;

    public ?int $pendingDeleteId = null;

    public int $perPage = 10;

    public bool $embedded = false;

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
        $this->ensureAnyPermissionAccess(['renewal.window.view', 'renewal.window.manage']);
    }

    public function render(): View
    {
        return view('livewire.renewal-windows', [
            'windows' => RenewalWindow::query()
                ->with('academicTerm')
                ->orderByDesc('created_at')
                ->paginate($this->perPage),
            'academicTerms' => AcademicTerm::query()
                ->orderByDesc('academic_year_start')
                ->orderByDesc('id')
                ->get()
                ->mapWithKeys(fn (AcademicTerm $term): array => [
                    $term->id => $term->label,
                ])
                ->all(),
        ]);
    }

    public function openCreateModal(): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');

        $this->resetForm();
        $this->showOnlyModal('showModal');
        $this->isEditing = false;
    }

    public function openEditModal(int $id): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');

        $window = RenewalWindow::query()->with('academicTerm')->findOrFail($id);

        $this->editingWindowId = $window->id;
        $this->isEditing = true;
        $this->academicTermId = (string) $window->academic_term_id;
        $this->opensAt = $window->opens_at?->format('Y-m-d\TH:i') ?? '';
        $this->closesAt = $window->closes_at?->format('Y-m-d\TH:i') ?? '';
        $this->isActive = $window->is_active;

        $this->showOnlyModal('showModal');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
        $this->resetForm();
    }

    public function save(): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');

        $validated = $this->validate($this->rules());

        $window = $this->editingWindowId !== null
            ? RenewalWindow::query()->findOrFail($this->editingWindowId)
            : new RenewalWindow;

        $window->fill([
            'academic_term_id' => (int) $validated['academicTermId'],
            'opens_at' => $validated['opensAt'],
            'closes_at' => $validated['closesAt'],
            'is_active' => $validated['isActive'],
        ]);

        $wasEditing = $this->isEditing;
        $window->save();
        app(ScholarshipApplicationService::class)->cycleForRenewalWindow($window->fresh());

        app(SecurityAuditService::class)->record(
            'scholarship',
            $wasEditing ? 'renewal_window_updated' : 'renewal_window_created',
            auth()->user(),
            $window,
            ['academic_term_id' => $window->academic_term_id, 'is_active' => (bool) $window->is_active],
        );

        $this->closeModal();
        $this->resetPage();

        $this->dispatch('toast', message: $wasEditing ? 'Renewal window updated successfully!' : 'Renewal window created successfully!', type: 'success');
    }

    public function toggleWindowStatus(int $id): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');
        $window = RenewalWindow::query()->findOrFail($id);
        $window->update(['is_active' => ! (bool) $window->is_active]);

        app(SecurityAuditService::class)->record(
            'scholarship',
            $window->is_active ? 'renewal_window_activated' : 'renewal_window_deactivated',
            auth()->user(),
            $window,
            ['academic_term_id' => $window->academic_term_id],
        );

        $this->dispatch('toast', message: $window->is_active ? 'Renewal window activated.' : 'Renewal window deactivated.', type: 'success');
    }

    public function confirmDelete(int $id): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');

        $this->pendingDeleteId = $id;
        $this->showOnlyModal('showDeleteModal');
    }

    public function proceedDelete(): void
    {
        $this->ensurePermissionAccess('renewal.window.manage');

        if ($this->pendingDeleteId !== null) {
            RenewalWindow::query()->findOrFail($this->pendingDeleteId)->delete();
        }

        $this->cancelDelete();
        $this->resetPage();

        $this->dispatch('toast', message: 'Renewal window deleted successfully!', type: 'success');
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->pendingDeleteId = null;
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'academicTermId' => ['required', Rule::exists('academic_terms', 'id')],
            'opensAt' => ['required', 'date'],
            'closesAt' => ['required', 'date', 'after:opensAt'],
            'isActive' => ['boolean'],
        ];
    }

    private function resetForm(): void
    {
        $this->editingWindowId = null;
        $this->isEditing = false;
        $this->academicTermId = '';
        $this->opensAt = '';
        $this->closesAt = '';
        $this->isActive = true;
    }
}
