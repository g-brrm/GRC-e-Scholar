<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Services\SecurityAuditService;
use App\Support\CsvSanitizer;
use App\Support\SystemSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Activity Logs')]
class ActivityLogs extends Component
{
    use WithPagination;

    public string $search = '';

    public string $moduleFilter = '';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public bool $showInspectModal = false;

    /** @var array<string, mixed>|null */
    public ?array $inspectingLog = null;

    public function inspectLog(int $logId): void
    {
        $log = AuditLog::query()
            ->with('user:id,name')
            ->findOrFail($logId);

        $tz = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $this->inspectingLog = [
            'id' => $log->id,
            'recorded' => $log->created_at?->timezone($tz)->format('M d, Y g:i:s A') ?? '—',
            'actor' => $log->user?->name ?? 'System',
            'module' => $log->module,
            'action' => $log->action,
            'target' => $log->target_type ? class_basename($log->target_type).($log->target_id ? ' #'.$log->target_id : '') : '—',
            'ip_address' => $log->ip_address ?? '—',
            'context' => $log->context ?? [],
        ];
        $this->showInspectModal = true;
    }

    public function closeInspectModal(): void
    {
        $this->showInspectModal = false;
        $this->inspectingLog = null;
    }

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
        $this->resetValidation();
        $this->resetPage();
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $filters = $this->validateFilters();
        $tz = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $rows = $this->filteredLogsQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(2000)
            ->get();

        app(SecurityAuditService::class)->record(
            'activity_logs',
            'activity_logs_exported',
            auth()->user(),
            null,
            ['row_count' => $rows->count(), 'module' => $filters['moduleFilter'] ?: 'all'],
        );

        $filename = 'activity-logs-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows, $tz): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['ID', 'Recorded', 'Actor', 'Module', 'Action', 'Target', 'IP Address', 'Context']);

            foreach ($rows as $log) {
                fputcsv($stream, CsvSanitizer::row([
                    $log->id,
                    $log->created_at?->timezone($tz)->format('Y-m-d H:i:s') ?? '',
                    $log->user?->name ?? 'System',
                    $log->module,
                    $log->action,
                    $log->target_type ? class_basename($log->target_type).($log->target_id ? ' #'.$log->target_id : '') : '',
                    $log->ip_address ?? '',
                    $log->context ? json_encode($log->context, JSON_UNESCAPED_SLASHES) : '{}',
                ]));
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render()
    {
        $filters = $this->validateFilters();
        $logs = $this->filteredLogsQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->simplePaginate(25);

        return view('livewire.activity-logs', [
            'logs' => $logs,
            'modules' => AuditLog::query()->distinct()->orderBy('module')->pluck('module'),
            'displayTimezone' => SystemSettings::string('app.display_timezone', 'Asia/Manila'),
        ]);
    }

    /**
     * @param  array{search: ?string, moduleFilter: ?string, dateFrom: ?string, dateTo: ?string}  $filters
     */
    private function filteredLogsQuery(array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $like = '%'.$search.'%';

        return AuditLog::query()
            ->with('user:id,name')
            ->select(['id', 'user_id', 'module', 'action', 'target_type', 'target_id', 'context', 'ip_address', 'created_at'])
            ->when(($filters['moduleFilter'] ?? '') !== '', fn (Builder $query): Builder => $query->where('module', $filters['moduleFilter']))
            ->when($search !== '', function (Builder $query) use ($like): void {
                $query->where(function (Builder $query) use ($like): void {
                    $query->whereHas('user', fn (Builder $userQuery): Builder => $userQuery->where('name', 'like', $like))
                        ->orWhere('module', 'like', $like)
                        ->orWhere('action', 'like', $like)
                        ->orWhere('target_type', 'like', $like)
                        ->orWhere('target_id', 'like', $like);
                });
            })
            ->when($filters['dateFrom'] ?? null, fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $filters['dateFrom']))
            ->when($filters['dateTo'] ?? null, fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $filters['dateTo']));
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
            'dateTo' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
        ])->validate();
    }
}
