<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Livewire\Concerns\HasBulkSelection;
use App\Models\AcademicTerm;
use App\Models\ScholarshipVoucher;
use App\Services\ScholarshipVoucherService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Scholarship Vouchers')]
class ScholarshipVouchers extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;
    use HasBulkSelection;
    use WithPagination;

    public string $statusFilter = 'all';

    public string $termFilter = 'current';

    public string $search = '';

    public int $perPage = 15;

    /** @var array<int, int> */
    public array $selectedVoucherIds = [];

    public bool $showBulkVoidModal = false;

    public string $bulkVoidReason = '';

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess(['renewal.requests.review', 'renewal.requests.approve']);
    }

    public function updatedSearch(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedTermFilter(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedSelectPage(bool $selected): void
    {
        $this->bulkSelectionMode = 'manual';
        $this->bulkSelectionTotal = 0;

        if (! $selected) {
            $this->selectedVoucherIds = [];

            return;
        }

        $this->selectedVoucherIds = $this->filteredQuery()
            ->paginate($this->perPage)
            ->getCollection()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function selectAllFiltered(): void
    {
        $ids = $this->filteredQuery()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        if ($ids === []) {
            $this->addError('bulk', 'No vouchers match the current filters.');

            return;
        }

        $this->selectedVoucherIds = $ids;
        $this->bulkSelectionMode = 'filtered';
        $this->bulkSelectionTotal = count($ids);
        $this->selectPage = false;
        $this->resetValidation('bulk');
    }

    public function exportSelected(): StreamedResponse
    {
        $this->ensureAnyPermissionAccess(['renewal.requests.review', 'renewal.requests.approve']);

        $ids = collect($this->selectedVoucherIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $vouchers = $this->filteredQuery()
            ->when($ids !== [], fn (Builder $q): Builder => $q->whereIn('id', $ids))
            ->get();

        return response()->streamDownload(function () use ($vouchers): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Student ID', 'Student Name', 'Term', 'Voucher Code', 'Issued At', 'Status']);

            foreach ($vouchers as $voucher) {
                fputcsv($stream, [
                    $voucher->renewalRequest?->user?->user_code ?? '-',
                    $voucher->renewalRequest?->user?->name ?? '-',
                    $voucher->renewalRequest?->academicTerm?->label ?? '-',
                    $voucher->code,
                    $voucher->issued_at?->format('Y-m-d H:i:s') ?? '-',
                    $voucher->status,
                ]);
            }

            fclose($stream);
        }, 'vouchers-selected.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public bool $showRedeemModal = false;

    public function clearSelection(): void
    {
        $this->selectedVoucherIds = [];
        $this->clearBulkSelection();
        $this->resetValidation('bulk');
    }

    public function selectedHasIssued(): bool
    {
        if ($this->selectedVoucherIds === []) {
            return false;
        }

        return ScholarshipVoucher::query()
            ->whereIn('id', $this->selectedVoucherIds)
            ->where('status', 'issued')
            ->exists();
    }

    public function confirmSingleVoid(int $voucherId): void
    {
        $this->selectedVoucherIds = [$voucherId];
        $this->confirmBulkVoid();
    }

    public function confirmSingleRedeem(int $voucherId): void
    {
        $this->selectedVoucherIds = [$voucherId];
        $this->confirmBulkRedeem();
    }

    public function confirmBulkRedeem(): void
    {
        $actor = auth()->user();
        abort_unless($actor !== null && $actor->hasEffectivePermission('vouchers.manage'), 403);

        if ($this->selectedVoucherIds === []) {
            $this->addError('bulk', 'Select at least one issued voucher to redeem.');

            return;
        }

        $this->resetValidation('bulk');
        $this->showRedeemModal = true;
    }

    public function cancelRedeem(): void
    {
        $this->showRedeemModal = false;
    }

    public function proceedRedeem(ScholarshipVoucherService $voucherService): void
    {
        $actor = auth()->user();
        abort_unless($actor !== null && $actor->hasEffectivePermission('vouchers.manage'), 403);

        $ids = collect($this->selectedVoucherIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $vouchers = ScholarshipVoucher::query()
            ->whereIn('id', $ids)
            ->where('status', 'issued')
            ->get();

        $redeemed = 0;
        foreach ($vouchers as $voucher) {
            $voucherService->redeem((string) $voucher->code, $actor);
            $redeemed++;
        }

        $this->showRedeemModal = false;
        $this->selectedVoucherIds = [];
        $this->selectPage = false;
        $this->dispatch('toast', message: "{$redeemed} issued voucher(s) marked redeemed.", type: 'success');
    }

    public function confirmBulkVoid(): void
    {
        $actor = auth()->user();
        abort_unless($actor !== null && $actor->hasEffectivePermission('vouchers.manage'), 403);

        if ($this->selectedVoucherIds === []) {
            $this->addError('bulk', 'Select at least one issued voucher to void.');

            return;
        }

        $this->bulkVoidReason = '';
        $this->resetValidation(['bulk', 'bulkVoidReason']);
        $this->showBulkVoidModal = true;
    }

    public function cancelBulkVoid(): void
    {
        $this->showBulkVoidModal = false;
        $this->bulkVoidReason = '';
        $this->resetValidation('bulkVoidReason');
    }

    public function proceedBulkVoid(ScholarshipVoucherService $voucherService): void
    {
        $actor = auth()->user();
        abort_unless($actor !== null && $actor->hasEffectivePermission('vouchers.manage'), 403);

        $validated = $this->validate([
            'bulkVoidReason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $ids = collect($this->selectedVoucherIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $vouchers = ScholarshipVoucher::query()
            ->whereIn('id', $ids)
            ->where('status', 'issued')
            ->get();

        $voided = 0;
        foreach ($vouchers as $voucher) {
            $voucherService->void($voucher, $actor, trim($validated['bulkVoidReason']));
            $voided++;
        }

        $this->cancelBulkVoid();
        $this->selectedVoucherIds = [];
        $this->selectPage = false;
        $this->dispatch('toast', message: "{$voided} issued voucher(s) voided.", type: 'success');
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->selectedVoucherIds = [];
        $this->selectPage = false;
        $this->termFilter = 'current';
        $this->resetPage();
    }

    protected function filterDropdownProperties(): array
    {
        return ['statusFilter', 'termFilter'];
    }

    public function render(): View
    {
        $this->ensureAnyPermissionAccess(['renewal.requests.review', 'renewal.requests.approve']);

        $baseQuery = $this->filteredQuery();
        $vouchers = (clone $baseQuery)->paginate($this->perPage);

        return view('livewire.scholarship-vouchers', [
            'vouchers' => $vouchers,
            'voucherStats' => [
                'total' => $vouchers->total(),
                'issued' => (clone $baseQuery)->where('status', 'issued')->count(),
                'redeemed' => (clone $baseQuery)->where('status', 'redeemed')->count(),
            ],
            'termOptions' => $this->termOptions(),
        ]);
    }

    private function filteredQuery(): Builder
    {
        return ScholarshipVoucher::query()
            ->with(['renewalRequest.user:id,name,user_code', 'renewalRequest.academicTerm:id,academic_year_start,academic_year_end,semester'])
            ->when(
                trim($this->search) !== '',
                function (Builder $query): void {
                    $term = trim($this->search);
                    $codeHash = hash('sha256', strtoupper($term));
                    $query->where(function (Builder $searchQuery) use ($term, $codeHash): void {
                        $searchQuery
                            ->where('code_hash', $codeHash)
                            ->orWhereHas('renewalRequest.user', function (Builder $userQuery) use ($term): void {
                                $userQuery
                                    ->where('name', 'like', '%'.$term.'%')
                                    ->orWhere('user_code', 'like', '%'.$term.'%');
                            });
                    });
                }
            )
            ->when(
                $this->statusFilter !== 'all',
                fn (Builder $query): Builder => $query->where('status', $this->statusFilter)
            )
            ->when(
                $this->termFilter === 'current',
                fn (Builder $query): Builder => $query->whereHas(
                    'renewalRequest',
                    fn (Builder $requestQuery): Builder => $requestQuery->where('academic_term_id', AcademicTerm::activeId() ?? 0)
                )
            )
            ->when(
                str_starts_with($this->termFilter, 'term:'),
                fn (Builder $query): Builder => $query->whereHas(
                    'renewalRequest',
                    fn (Builder $requestQuery): Builder => $requestQuery->where('academic_term_id', (int) str_replace('term:', '', $this->termFilter))
                )
            )
            ->latest('issued_at');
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
