<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\ScholarshipVoucher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Scholarship Vouchers')]
class ScholarshipVouchers extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;
    use WithPagination;

    public string $statusFilter = 'all';

    public string $termFilter = 'current';

    public string $search = '';

    public int $perPage = 15;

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
                $this->search !== '',
                fn (Builder $query): Builder => $query->whereHas('renewalRequest.user', function (Builder $userQuery): void {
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
