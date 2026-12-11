<?php

namespace App\Livewire;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class ActivityLogs extends Component
{
    use WithPagination;

    public string $search = '';

    public string $moduleFilter = '';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function applyFilters(): void
    {
        $this->validateFilters();
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'moduleFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function render()
    {
        $filters = $this->validateFilters();
        $search = trim($filters['search'] ?? '');
        $like = '%'.$search.'%';

        $logs = AuditLog::query()
            ->with('user:id,name')
            ->select(['id', 'user_id', 'module', 'action', 'target_type', 'target_id', 'created_at'])
            ->when($filters['moduleFilter'] !== '', fn (Builder $query): Builder => $query->where('module', $filters['moduleFilter']))
            ->when($search !== '', function (Builder $query) use ($like): void {
                $query->where(function (Builder $query) use ($like): void {
                    $query->whereHas('user', fn (Builder $userQuery): Builder => $userQuery->where('name', 'like', $like))
                        ->orWhere('module', 'like', $like)
                        ->orWhere('action', 'like', $like)
                        ->orWhere('target_type', 'like', $like)
                        ->orWhere('target_id', 'like', $like);
                });
            })
            ->when($filters['dateFrom'], fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $filters['dateFrom']))
            ->when($filters['dateTo'], fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $filters['dateTo']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->simplePaginate(25);

        return view('livewire.activity-logs', [
            'logs' => $logs,
            'modules' => AuditLog::query()->distinct()->orderBy('module')->pluck('module'),
        ]);
    }

    /**
     * @return array{search: string, moduleFilter: string, dateFrom: ?string, dateTo: ?string}
     */
    private function validateFilters(): array
    {
        return Validator::make([
            'search' => $this->search,
            'moduleFilter' => $this->moduleFilter,
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
        ], [
            'search' => ['nullable', 'string', 'max:100'],
            'moduleFilter' => ['nullable', 'string', 'max:100'],
            'dateFrom' => ['nullable', 'date_format:Y-m-d'],
            'dateTo' => ['nullable', 'date_format:Y-m-d'],
        ])->validate();
    }
}
