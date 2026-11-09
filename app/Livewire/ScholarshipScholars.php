<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\RevealsGeneratedPassword;
use App\Models\User;
use App\Services\SecurityAuditService;
use App\Services\UserPasswordResetService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Scholars')]
class ScholarshipScholars extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use RevealsGeneratedPassword;
    use WithPagination;

    public string $search = '';

    public int $perPage = 15;

    public bool $showEditModal = false;

    public bool $showResetScholarPasswordModal = false;

    public ?int $pendingResetScholarPasswordId = null;

    public ?int $editingScholarId = null;

    public string $yearLevel = '';

    public string $scholarshipType = '';

    public function mount(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openEditModal(int $scholarId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $scholar = $this->studentQuery()->findOrFail($scholarId);

        $this->editingScholarId = $scholar->id;
        $this->yearLevel = (string) ($scholar->year_level ?? '');
        $this->scholarshipType = (string) ($scholar->scholarship_type ?? '');
        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingScholarId = null;
        $this->yearLevel = '';
        $this->scholarshipType = '';
        $this->resetValidation();
    }

    public function confirmResetScholarPassword(int $scholarId): void
    {
        $this->ensureSuperAdminAccess();
        $this->studentQuery()->findOrFail($scholarId);
        $this->pendingResetScholarPasswordId = $scholarId;
        $this->showOnlyModal('showResetScholarPasswordModal');
    }

    public function cancelResetScholarPassword(): void
    {
        $this->showResetScholarPasswordModal = false;
        $this->pendingResetScholarPasswordId = null;
    }

    public function proceedResetScholarPassword(UserPasswordResetService $passwordResetService): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingResetScholarPasswordId === null) {
            $this->cancelResetScholarPassword();

            return;
        }

        $scholar = $this->studentQuery()->findOrFail($this->pendingResetScholarPasswordId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $temporaryPassword = $passwordResetService->reset($scholar, $actor);

        $this->cancelResetScholarPassword();
        $this->revealGeneratedPassword($temporaryPassword);
    }

    public function saveScholar(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        if ($this->editingScholarId === null) {
            throw ValidationException::withMessages([
                'editingScholarId' => 'Select a scholar before saving.',
            ]);
        }

        $validated = $this->validate([
            'yearLevel' => ['nullable', 'string', 'max:50'],
            'scholarshipType' => ['nullable', 'string', 'max:100'],
        ]);

        $scholar = $this->studentQuery()->findOrFail($this->editingScholarId);
        $scholar->update([
            'year_level' => filled($validated['yearLevel']) ? trim($validated['yearLevel']) : null,
            'scholarship_type' => filled($validated['scholarshipType']) ? trim($validated['scholarshipType']) : null,
        ]);

        app(SecurityAuditService::class)->record(
            'scholarship',
            'scholar_updated',
            auth()->user(),
            $scholar,
            [
                'year_level' => $scholar->year_level,
                'scholarship_type' => $scholar->scholarship_type,
            ],
        );

        $this->closeEditModal();
        $this->dispatch('toast', message: 'Scholar record updated.', type: 'success');
    }

    public function render(): View
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');

        return view('livewire.scholarship-scholars', [
            'scholars' => $this->studentQuery()
                ->when($this->search !== '', function (Builder $query): void {
                    $query->where(function (Builder $searchQuery): void {
                        $searchQuery
                            ->where('name', 'like', '%'.$this->search.'%')
                            ->orWhere('user_code', 'like', '%'.$this->search.'%')
                            ->orWhere('email', 'like', '%'.$this->search.'%');
                    });
                })
                ->orderBy('name')
                ->paginate($this->perPage),
        ]);
    }

    private function studentQuery(): Builder
    {
        return User::query()
            ->visibleTo(auth()->user())
            ->with('department:id,name')
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'student'));
    }
}
