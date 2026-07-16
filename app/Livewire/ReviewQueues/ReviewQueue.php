<?php

namespace App\Livewire\ReviewQueues;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\AcademicTerm;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

abstract class ReviewQueue extends Component
{
    use EnsuresSuperAdminAccess, WithPagination;

    public string $search = '';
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

        $items = $query->orderByDesc('created_at')->simplePaginate($this->perPage);

        return view($this->queueView(), ['items' => $items]);
    }

    public function openReview(int $id): void
    {
        $this->ensureAnyPermissionAccess($this->accessPermissions());
        $this->reviewingItem = (new ($this->modelClass()))->with($this->reviewWith())->findOrFail($id);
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
        if ($extraRules = $this->extraFieldRules()) {
            $this->validate($extraRules);
        }
        $this->reviewingItem->update($this->approveUpdateData($this->reviewingItem));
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
        $requirement = $this->rejectReasonRequirement();
        if ($requirement === 'required') {
            $this->validate(['rejectionReason' => 'required|string|max:1000']);
        }
        $data = $this->rejectUpdateData($this->reviewingItem);
        $this->reviewingItem->update($data);
        $this->dispatch('toast', message: $this->rejectToastMessage(), type: 'warning');
        $this->closeReview();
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

    abstract protected function queryPendingItems(int $termId): Builder;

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
