<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Renewal Requests')]
class RenewalRequests extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;
    use WithPagination;

    public string $statusFilter = 'all';

    public string $termFilter = 'current';

    public string $search = '';

    public int $perPage = 15;

    public bool $showReviewModal = false;

    public ?int $reviewingRequestId = null;

    public string $approvalAction = '';

    public string $voucher = '';

    public string $controlNumber = '';

    public string $notes = '';

    /** @var array<int, array{key: string, label: string, status: string, isComplete: bool, route: string}> */
    public array $studentComplianceChecklist = [];

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess(['renewal.requests.review', 'renewal.requests.approve']);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTermFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->termFilter = 'current';
        $this->resetPage();
    }

    protected function filterDropdownProperties(): array
    {
        return ['statusFilter', 'termFilter'];
    }

    public function openReviewModal(int $requestId): void
    {
        $request = RenewalRequest::query()
            ->with(['user:id,name,user_code', 'academicTerm:id,academic_year_start,academic_year_end,semester'])
            ->findOrFail($requestId);

        $this->reviewingRequestId = $request->id;

        $service = app(StudentComplianceService::class);
        $this->studentComplianceChecklist = $service->complianceChecklist($request->user, $request->academic_term_id);

        $this->showReviewModal = true;
    }

    public function closeReviewModal(): void
    {
        $this->showReviewModal = false;
        $this->reviewingRequestId = null;
        $this->approvalAction = '';
        $this->voucher = '';
        $this->controlNumber = '';
        $this->notes = '';
        $this->studentComplianceChecklist = [];
    }

    public function approveRequest(): void
    {
        $this->ensurePermissionAccess('renewal.requests.approve');

        $this->validate([
            'voucher' => 'required|string|max:100',
            'controlNumber' => 'required|string|max:100',
        ]);

        $request = RenewalRequest::query()->findOrFail($this->reviewingRequestId);
        $request->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'voucher' => $this->voucher,
            'control_number' => $this->controlNumber,
        ]);

        $this->closeReviewModal();
        $this->dispatch('toast', message: 'Renewal request approved successfully.', type: 'success');
    }

    public function rejectRequest(): void
    {
        $this->validate([
            'notes' => 'required|string|min:1',
        ]);

        $request = RenewalRequest::query()->findOrFail($this->reviewingRequestId);
        $request->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'notes' => $this->notes,
        ]);

        $this->closeReviewModal();
        $this->dispatch('toast', message: 'Renewal request rejected.', type: 'success');
    }

    public function canApprove(): bool
    {
        return $this->canAccessPermission('renewal.requests.approve');
    }

    public function render(): View
    {
        return view('livewire.renewal-requests', [
            'requests' => $this->filteredQuery()->simplePaginate($this->perPage),
            'termOptions' => $this->termOptions(),
        ]);
    }

    private function filteredQuery(): Builder
    {
        return RenewalRequest::query()
            ->with(['user:id,name,user_code', 'academicTerm:id,academic_year_start,academic_year_end,semester'])
            ->when(
                $this->search !== '',
                fn (Builder $query): Builder => $query->whereHas('user', function (Builder $userQuery): void {
                    $userQuery
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%');
                })
            )
            ->when(
                $this->statusFilter !== 'all',
                fn (Builder $query): Builder => $query->where('status', $this->statusFilter)
            )
            ->when(
                $this->termFilter === 'current',
                fn (Builder $query): Builder => $query->where('academic_term_id', AcademicTerm::activeId() ?? 0)
            )
            ->when(
                str_starts_with($this->termFilter, 'term:'),
                fn (Builder $query): Builder => $query->where('academic_term_id', (int) str_replace('term:', '', $this->termFilter))
            )
            ->orderByDesc('created_at');
    }

    /**
     * @return array<string, string>
     */
    private function termOptions(): array
    {
        $options = [
            'current' => 'Current Active Term',
            'all' => 'Show All Terms',
        ];

        $termOptions = AcademicTerm::query()
            ->orderByDesc('academic_year_start')
            ->orderByDesc('id')
            ->get()
            ->mapWithKeys(fn (AcademicTerm $term): array => [
                'term:'.$term->id => $term->label,
            ])
            ->all();

        return [...$options, ...$termOptions];
    }
}
