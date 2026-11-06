<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Services\SecurityAuditService;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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

        $validated = $this->validate([
            'voucher' => 'required|string|max:100',
            'controlNumber' => 'required|string|max:100',
        ]);

        $request = DB::transaction(function () use ($validated): RenewalRequest {
            $request = $this->finalizePendingRequest([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'voucher' => trim($validated['voucher']),
                'control_number' => trim($validated['controlNumber']),
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'renewal_approved',
                auth()->user(),
                $request,
                [
                    'voucher' => $request->voucher,
                    'control_number' => $request->control_number,
                ],
            );

            return $request;
        });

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

        $request = DB::transaction(function () use ($validated): RenewalRequest {
            $request = $this->finalizePendingRequest([
                'status' => 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'notes' => $validated['notes'],
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'renewal_rejected',
                auth()->user(),
                $request,
                ['reason' => $request->notes],
            );

            return $request;
        });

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
            'requests' => $this->filteredQuery()->paginate($this->perPage),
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
     * Finalize only a still-submitted request so a stale staff screen cannot overwrite a decision.
     *
     * @param  array<string, mixed>  $data
     */
    private function finalizePendingRequest(array $data): RenewalRequest
    {
        if ($this->reviewingRequestId === null) {
            throw ValidationException::withMessages([
                'reviewingRequestId' => 'Select a submitted renewal request before taking action.',
            ]);
        }

        $updated = RenewalRequest::query()
            ->whereKey($this->reviewingRequestId)
            ->where('status', 'submitted')
            ->update($data);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'reviewingRequestId' => 'This renewal request has already been finalized.',
            ]);
        }

        return RenewalRequest::query()->findOrFail($this->reviewingRequestId);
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
