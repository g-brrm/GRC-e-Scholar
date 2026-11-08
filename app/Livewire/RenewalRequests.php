<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Services\ScholarshipReviewService;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Renewal Request Records')]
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
        $this->ensureAnyPermissionAccess(['renewal.requests.review', 'renewal.requests.approve']);

        $request = RenewalRequest::query()
            ->with([
                'user:id,name,user_code',
                'academicTerm:id,academic_year_start,academic_year_end,semester',
                'scholarshipRuleSet',
                'scholarshipVoucher',
            ])
            ->findOrFail($requestId);

        $this->reviewingRequestId = $request->id;

        $service = app(StudentComplianceService::class);
        $this->studentComplianceChecklist = $service->renewalChecklist(
            $request->user,
            $request->academic_term_id,
            $request->scholarshipRuleSet,
        );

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

        app(ScholarshipReviewService::class)->approveRenewal(
            $this->pendingRequestForAction(),
            auth()->user(),
        );

        $this->closeReviewModal();
        $this->dispatch('toast', message: 'Renewal request approved successfully.', type: 'success');
    }

    public function rejectRequest(): void
    {
        $this->ensurePermissionAccess('renewal.requests.review');

        $this->notes = trim($this->notes);
        $validated = $this->validate([
            'notes' => 'required|string|max:1000',
        ]);

        app(ScholarshipReviewService::class)->reject(
            $this->pendingRequestForAction(),
            auth()->user(),
            $validated['notes'],
        );

        $this->closeReviewModal();
        $this->dispatch('toast', message: 'Renewal request rejected.', type: 'success');
    }

    public function canApprove(): bool
    {
        return (auth()->user()?->isScholarshipHead() === true
                || auth()->user()?->hasRole('superadmin') === true)
            && $this->canAccessPermission('renewal.requests.approve');
    }

    public function render(): View
    {
        $this->ensureAnyPermissionAccess(['renewal.requests.review', 'renewal.requests.approve']);

        return view('livewire.renewal-requests', [
            'requests' => $this->filteredQuery()->paginate($this->perPage),
            'termOptions' => $this->termOptions(),
        ]);
    }

    private function filteredQuery(): Builder
    {
        return RenewalRequest::query()
            ->with([
                'user:id,name,user_code',
                'academicTerm:id,academic_year_start,academic_year_end,semester',
                'scholarshipVoucher',
            ])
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

    private function pendingRequestForAction(): RenewalRequest
    {
        if ($this->reviewingRequestId === null) {
            throw ValidationException::withMessages([
                'reviewingRequestId' => 'Select a submitted renewal request before taking action.',
            ]);
        }

        $request = RenewalRequest::query()
            ->whereKey($this->reviewingRequestId)
            ->whereIn('status', ['submitted', 'pending_review'])
            ->first();

        if ($request === null) {
            throw ValidationException::withMessages([
                'reviewingRequestId' => 'This renewal request has already been finalized.',
            ]);
        }

        return $request;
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
