<?php

namespace App\Livewire\ReviewQueues;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

abstract class ReviewQueue extends Component
{
    use EnsuresSuperAdminAccess, WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $termFilter = 'current';

    public int $perPage = 15;

    public bool $showReviewModal = false;

    public ?int $reviewingItemId = null;

    public mixed $reviewingItem = null;

    public string $action = '';

    public string $rejectionReason = '';

    public string $voucher = '';

    public string $controlNumber = '';

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess($this->accessPermissions());
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $termId = $this->resolveTermId();
        $query = $this->queryPendingItems($termId);
        $query->with($this->queryWith());

        if ($this->search) {
            $query->whereHas('user', function (Builder $q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('user_code', 'like', "%{$this->search}%");
            });
        }

        if ($this->hasStatusFilter() && $this->statusFilter !== 'all') {
            $query->where($this->statusField(), $this->statusFilter);
        }

        $items = $query->orderByDesc('created_at')->paginate($this->perPage);

        return view($this->queueView(), [
            'items' => $items,
            'currentTerm' => AcademicTerm::find($termId),
        ]);
    }

    public function openReview(int $id): void
    {
        $this->ensureAnyPermissionAccess($this->accessPermissions());

        $this->reviewingItem = $this->queryPendingItems($this->resolveTermId())
            ->with($this->reviewWith())
            ->findOrFail($id);
        $this->reviewingItemId = $id;
        $this->showReviewModal = true;
    }

    public function closeReview(): void
    {
        $this->reset([
            'showReviewModal',
            'reviewingItemId',
            'reviewingItem',
            'action',
            'rejectionReason',
            'voucher',
            'controlNumber',
        ]);
        $this->resetValidation();
    }

    public function approve(): void
    {
        $this->ensureAnyPermissionAccess($this->approvePermissions());
        $item = $this->reviewingItemForAction();

        if ($extraRules = $this->extraFieldRules()) {
            $this->validate($extraRules);
        }

        DB::transaction(function () use ($item): void {
            $this->updatePendingItem($item, $this->approveUpdateData($item));
            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                $item instanceof RenewalRequest ? 'renewal_approved' : 'requirement_approved',
                auth()->user(),
                $item,
            );
        });
        $this->dispatch('toast', message: $this->approveToastMessage(), type: 'success');
        $this->closeReview();
    }

    public function prepareRejection(): void
    {
        $this->action = 'reject';
    }

    public function cancelAction(): void
    {
        $this->reset(['action', 'rejectionReason']);
    }

    public function reject(): void
    {
        $this->ensureAnyPermissionAccess($this->rejectPermissions());
        $item = $this->reviewingItemForAction();
        $requirement = $this->rejectReasonRequirement();
        if ($requirement === 'required') {
            $this->validate(['rejectionReason' => 'required|string|max:1000']);
        }
        $data = $this->rejectUpdateData($item);
        DB::transaction(function () use ($item, $data): void {
            $this->updatePendingItem($item, $data);
            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                $item instanceof RenewalRequest ? 'renewal_rejected' : 'requirement_rejected',
                auth()->user(),
                $item,
                ['reason' => $this->rejectionReason],
            );
        });
        $this->dispatch('toast', message: $this->rejectToastMessage(), type: 'warning');
        $this->closeReview();
    }

    protected function reviewingItemForAction(): Model
    {
        if ($this->reviewingItemId === null) {
            throw ValidationException::withMessages([
                'reviewingItemId' => 'Select a pending record before taking action.',
            ]);
        }

        $item = $this->queryPendingItems($this->resolveTermId())->find($this->reviewingItemId);

        if (! $item instanceof Model) {
            throw ValidationException::withMessages([
                'reviewingItemId' => 'This record is no longer pending or is outside your access scope.',
            ]);
        }

        $this->reviewingItem = $item;

        return $item;
    }

    /**
     * Apply a review decision only while the record remains pending.
     *
     * @param  array<string, mixed>  $data
     */
    protected function updatePendingItem(Model $item, array $data): void
    {
        $updated = $this->queryPendingItems($this->resolveTermId())
            ->whereKey($item->getKey())
            ->update($data);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'reviewingItemId' => 'This record has already been finalized.',
            ]);
        }
    }

    protected function resolveTermId(): ?int
    {
        if ($this->termFilter === 'current') {
            return AcademicTerm::activeId();
        }
        if ($this->termFilter === 'all') {
            return null;
        }

        return (int) $this->termFilter;
    }

    // ---- HOOKS (overridable by subclasses) ----

    abstract protected function queueTitle(): string;

    abstract protected function accessPermissions(): array;

    abstract protected function queryPendingItems(?int $termId): Builder;

    abstract protected function modelClass(): string;

    abstract protected function approveUpdateData($item): array;

    // ---- Default hooks ----

    protected function queueDescription(): string
    {
        return '';
    }

    protected function queueView(): string
    {
        return 'livewire.review-queues.'.Str::kebab(class_basename(static::class));
    }

    protected function queryWith(): array
    {
        return ['user:id,name,user_code'];
    }

    protected function reviewWith(): array
    {
        return $this->queryWith();
    }

    protected function approvePermissions(): array
    {
        return $this->accessPermissions();
    }

    protected function rejectPermissions(): array
    {
        return $this->accessPermissions();
    }

    protected function rejectReasonRequirement(): string
    {
        return 'required';
    }

    protected function rejectUpdateData($item): array
    {
        return ['status' => 'rejected'];
    }

    protected function statusField(): ?string
    {
        return 'status';
    }

    protected function hasStatusFilter(): bool
    {
        return true;
    }

    protected function approveExtraFields(): array
    {
        return [];
    }

    protected function extraFieldRules(): array
    {
        return [];
    }

    protected function approveToastMessage(): string
    {
        return 'Item approved successfully.';
    }

    protected function rejectToastMessage(): string
    {
        return 'Item rejected.';
    }
}
