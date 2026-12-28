<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\EmployeeDutySchedule;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipVoucherIssue;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\DepartmentDirectory;
use App\Services\ScholarshipReviewMetrics;
use App\Services\ScholarshipVoucherService;
use App\Services\SecurityAuditService;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Scholarship Reports')]
class Reports extends Component
{
    use EnsuresSuperAdminAccess;
    use WithPagination;

    #[Url(as: 'tab', history: true)]
    public string $tab = 'compliance';

    public string $search = '';

    public string $termFilter = 'active';

    public string $departmentFilter = 'all';

    public string $statusFilter = 'all';

    public string $applicationType = 'renewal';

    public string $fromDate = '';

    public string $toDate = '';

    public int $perPage = 15;

    /** @var array<int, string> */
    private const VALID_TABS = ['compliance', 'at_risk', 'department_breakdown', 'applications', 'vouchers', 'attendance'];

    /** @var array<int, string> */
    private const DEPARTMENT_SCOPED_TABS = ['duty_hours', 'duty_incomplete', 'attendance'];

    /** @var array<int, int> */
    private const ALLOWED_PER_PAGE = [10, 15, 25, 50, 100];

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess(['attendance.reports.view', 'scholarship.scholars.view', 'attendance.logs.view.department']);

        $scopedDepartmentId = $this->scopedDepartmentId();
        if ($scopedDepartmentId !== null) {
            $this->departmentFilter = (string) $scopedDepartmentId;
            if (! in_array($this->tab, self::DEPARTMENT_SCOPED_TABS, true)) {
                $this->tab = 'duty_hours';
            }

            return;
        }

        if (! in_array($this->tab, self::VALID_TABS, true)) {
            $this->tab = 'compliance';
        }
    }

    public function selectTab(string $tab): void
    {
        $allowed = $this->scopedDepartmentId() !== null
            ? self::DEPARTMENT_SCOPED_TABS
            : self::VALID_TABS;

        if (! in_array($tab, $allowed, true)) {
            return;
        }

        $this->tab = $tab;
        $this->statusFilter = 'all';
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTermFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedApplicationType(): void
    {
        $this->statusFilter = 'all';
        $this->resetPage();
    }

    public function updatedFromDate(): void
    {
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, self::ALLOWED_PER_PAGE, true)) {
            $this->perPage = 15;
        }

        $this->resetPage();
    }

    public function scopedDepartmentId(): ?int
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return null;
        }

        if ($user->isSuperAdmin() || $user->hasRole('admin')) {
            return null;
        }

        if ($user->hasRole('department_head')) {
            // Return 0 sentinel when unassigned so DepartmentDirectory::departmentIdsFor(0) returns [] (fail closed).
            return $user->department_id !== null ? (int) $user->department_id : 0;
        }

        return null;
    }

    private function effectiveDepartmentFilter(): string
    {
        $scopedDepartmentId = $this->scopedDepartmentId();

        return $scopedDepartmentId !== null ? (string) $scopedDepartmentId : $this->departmentFilter;
    }

    public function hasActiveFilters(): bool
    {
        return trim($this->search) !== ''
            || $this->termFilter !== 'active'
            || ($this->scopedDepartmentId() === null && $this->departmentFilter !== 'all')
            || $this->statusFilter !== 'all'
            || $this->applicationType !== 'renewal'
            || $this->fromDate !== ''
            || $this->toDate !== '';
    }

    public function clearFilters(): void
    {
        $scopedDepartmentId = $this->scopedDepartmentId();

        $this->search = '';
        $this->termFilter = 'active';
        $this->departmentFilter = $scopedDepartmentId !== null ? (string) $scopedDepartmentId : 'all';
        $this->statusFilter = 'all';
        $this->applicationType = 'renewal';
        $this->fromDate = '';
        $this->toDate = '';
        $this->resetPage();
    }

    public function exportXlsx(): StreamedResponse
    {
        $this->ensureAnyPermissionAccess(['attendance.reports.view', 'scholarship.scholars.view', 'attendance.logs.view.department']);

        [$headings, $rows] = $this->buildExportDataset();
        $filename = sprintf('grc-report-%s-%s.xlsx', $this->tab, now()->format('Ymd-His'));

        $this->recordExportAudit('xlsx', count($rows));

        return response()->streamDownload(function () use ($headings, $rows): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle(substr(str_replace('_', ' ', ucfirst($this->tab)), 0, 31));

            $sheet->fromArray($headings, null, 'A1');
            if ($rows !== []) {
                $sheet->fromArray($rows, null, 'A2');
            }

            $lastCol = Coordinate::stringFromColumnIndex(count($headings));
            $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '18181B']],
            ]);
            $sheet->setAutoFilter("A1:{$lastCol}1");
            $sheet->freezePane('A2');

            foreach (range(1, count($headings)) as $colIdx) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx);
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function exportCsv(): StreamedResponse
    {
        $this->ensureAnyPermissionAccess(['attendance.reports.view', 'scholarship.scholars.view', 'attendance.logs.view.department']);

        [$headings, $rows] = $this->buildExportDataset();
        $filename = sprintf('grc-report-%s-%s.csv', $this->tab, now()->format('Y-m-d'));

        $this->recordExportAudit('csv', count($rows));

        return response()->streamDownload(function () use ($headings, $rows): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, array_map($this->safeCsvCell(...), $headings));

            foreach ($rows as $row) {
                fputcsv($stream, array_map($this->safeCsvCell(...), $row));
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCsvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, scalar|null>>}
     */
    private function buildExportDataset(): array
    {
        if ($this->scopedDepartmentId() !== null) {
            if ($this->tab === 'attendance') {
                $headings = ['Date', 'Student ID', 'Scholar Name', 'Time In', 'Time Out', 'Status'];
                $rows = $this->departmentDutyLogsQuery()->get()->map(fn (AttendanceLog $log): array => [
                    $log->log_date?->format('Y-m-d') ?? '',
                    $log->user?->user_code ?? '',
                    $log->user?->name ?? '',
                    $log->time_in?->format('H:i') ?? '',
                    $log->time_out?->format('H:i') ?? '',
                    $log->status ?? '',
                ])->all();

                return [$headings, $rows];
            }

            $summary = $this->departmentDutySummaryCollection();
            if ($this->tab === 'duty_incomplete') {
                $summary = $summary->filter(fn (array $row): bool => ! $row['is_complete'])->values();
            }

            $headings = ['Student ID', 'Scholar Name', 'Required Hours', 'Rendered Hours', 'Remaining Hours', 'Progress (%)', 'Status'];
            $rows = $summary->map(fn (array $row): array => [
                $row['student_code'],
                $row['student_name'],
                $row['required'],
                $row['rendered'],
                $row['remaining'],
                $row['percent'],
                $row['status_label'],
            ])->all();

            return [$headings, $rows];
        }

        if ($this->tab === 'compliance') {
            $headings = ['Student ID', 'Scholar Name', 'Department', 'Gratis Hours', 'Fellowships', 'Caregroup', 'Devotion Approved', 'Grade Slips', 'Status'];
            $rows = $this->complianceQuery()->get()->map(fn ($scholar): array => [
                $scholar->user_code,
                $scholar->name,
                $scholar->department?->name ?? '',
                (float) ($scholar->gratis_hours_sum_hours ?? 0),
                (int) ($scholar->fellowship_attended_count ?? 0),
                (int) ($scholar->caregroup_attended_count ?? 0),
                (int) ($scholar->devotion_approved_count ?? 0),
                (int) ($scholar->grade_slips_count ?? 0),
                $scholar->status,
            ])->all();

            return [$headings, $rows];
        }

        if ($this->tab === 'at_risk') {
            $thresholds = $this->complianceThresholds();
            $headings = ['Student ID', 'Scholar Name', 'Department', 'Gratis Hours', 'Fellowships', 'Caregroup', 'Devotion Approved', 'Grade Slips', 'Missing Requirements'];
            $rows = $this->atRiskScholarsCollection()->map(function ($scholar) use ($thresholds): array {
                return [
                    $scholar->user_code,
                    $scholar->name,
                    $scholar->department?->name ?? '',
                    (float) ($scholar->gratis_hours_sum_hours ?? 0),
                    (int) ($scholar->fellowship_attended_count ?? 0),
                    (int) ($scholar->caregroup_attended_count ?? 0),
                    (int) ($scholar->devotion_approved_count ?? 0),
                    (int) ($scholar->grade_slips_count ?? 0),
                    implode('; ', $this->missingRequirementsFor($scholar, $thresholds)),
                ];
            })->all();

            return [$headings, $rows];
        }

        if ($this->tab === 'department_breakdown') {
            $thresholds = $this->complianceThresholds();
            $headings = ['Department', 'Total Scholars', 'Fully Compliant', 'At-Risk / Incomplete', 'Compliance Rate (%)', 'Pending Renewals', 'Active Vouchers'];
            $rows = $this->departmentBreakdownCollection($thresholds)->map(fn (array $row): array => [
                $row['department_name'],
                $row['total_scholars'],
                $row['compliant_count'],
                $row['at_risk_count'],
                $row['compliance_rate'].'%',
                $row['pending_renewals'],
                $row['active_vouchers'],
            ])->all();

            return [$headings, $rows];
        }

        if ($this->tab === 'applications') {
            $headings = ['Type', 'Student ID', 'Scholar Name', 'Department', 'Academic Term', 'Status', 'Submitted At'];
            $rows = $this->applicationsQuery()->get()->map(fn ($app): array => [
                ucfirst($this->applicationType),
                $app->user?->user_code ?? '',
                $app->user?->name ?? '',
                $app->user?->department?->name ?? '',
                $app->academicTerm?->label ?? '',
                $app->status,
                $app->created_at?->format('Y-m-d H:i') ?? '',
            ])->all();

            return [$headings, $rows];
        }

        if ($this->tab === 'vouchers') {
            $headings = ['Voucher Reference', 'Student ID', 'Scholar Name', 'Academic Term', 'Status', 'Issued At'];
            $rows = $this->vouchersQuery()->get()->map(fn ($voucher): array => [
                $voucher->code_reference,
                $voucher->renewalRequest?->user?->user_code ?? '',
                $voucher->renewalRequest?->user?->name ?? '',
                $voucher->renewalRequest?->academicTerm?->label ?? '',
                $voucher->status,
                $voucher->issued_at?->format('Y-m-d H:i') ?? '',
            ])->all();

            return [$headings, $rows];
        }

        $headings = ['Date', 'User Code', 'Name', 'Department', 'Time In', 'Time Out', 'Status'];
        $rows = $this->attendanceQuery()->get()->map(fn ($log): array => [
            $log->log_date?->format('Y-m-d') ?? $log->created_at?->format('Y-m-d') ?? '',
            $log->user?->user_code ?? '',
            $log->user?->name ?? '',
            $log->user?->department?->name ?? '',
            $log->time_in?->format('H:i') ?? '',
            $log->time_out?->format('H:i') ?? '',
            $log->status ?? '',
        ])->all();

        return [$headings, $rows];
    }

    public function render(): View
    {
        $this->ensureAnyPermissionAccess(['attendance.reports.view', 'scholarship.scholars.view', 'attendance.logs.view.department']);

        $termOptions = AcademicTerm::query()
            ->orderByDesc('academic_year_start')
            ->orderByDesc('id')
            ->get(['id', 'academic_year_start', 'academic_year_end', 'semester', 'is_active']);

        if ($this->scopedDepartmentId() !== null) {
            if (! in_array($this->tab, self::DEPARTMENT_SCOPED_TABS, true)) {
                $this->tab = 'duty_hours';
            }

            $dutySummary = $this->departmentDutySummaryCollection();
            $requiredHours = (int) (ScholarshipRuleSet::current()?->gratis_required_hours ?? 60);
            $completedCount = $dutySummary->where('is_complete', true)->count();
            $incompleteCount = $dutySummary->where('is_complete', false)->count();
            $totalDutyScholars = $dutySummary->count();
            $completionRate = $totalDutyScholars > 0
                ? round(($completedCount / $totalDutyScholars) * 100, 1).'%'
                : '0%';

            $filteredSummary = $this->tab === 'duty_incomplete'
                ? $dutySummary->where('is_complete', false)->values()
                : $dutySummary;

            $records = $this->tab === 'attendance'
                ? $this->departmentDutyLogsQuery()->paginate($this->perPage)
                : $this->paginateCollection($filteredSummary);

            return view('livewire.reports', [
                'records' => $records,
                'stats' => [
                    ['label' => 'Duty scholars', 'value' => $totalDutyScholars, 'icon' => 'users', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                    ['label' => 'Completed hours', 'value' => $completedCount, 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                    ['label' => 'Behind / incomplete', 'value' => $incompleteCount, 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
                ],
                'dutyCompletionRate' => $completionRate,
                'requiredHours' => $requiredHours,
                'analyticsSummary' => [],
                'complianceBottlenecks' => [],
                'topBreakdown' => [],
                'termTrends' => [],
                'thresholds' => [],
                'termOptions' => $termOptions,
                'departmentOptions' => [],
                'isDepartmentScoped' => true,
            ]);
        }

        $thresholds = $this->complianceThresholds();
        $activeScholars = $this->complianceQuery()->where('status', 'active')->get();

        $records = match ($this->tab) {
            'at_risk' => $this->paginateCollection($this->atRiskScholarsCollection($activeScholars)),
            'department_breakdown' => $this->paginateCollection($this->departmentBreakdownCollection($thresholds, $activeScholars)),
            'applications' => $this->applicationsQuery()->paginate($this->perPage),
            'vouchers' => $this->vouchersQuery()->paginate($this->perPage),
            'attendance' => $this->attendanceQuery()->paginate($this->perPage),
            default => $this->complianceQuery()->paginate($this->perPage),
        };

        return view('livewire.reports', [
            'records' => $records,
            'stats' => $this->buildStats($activeScholars),
            'analyticsSummary' => $this->buildAnalyticsSummary($thresholds, $activeScholars),
            'complianceBottlenecks' => $this->buildComplianceBottlenecks($thresholds, $activeScholars),
            'topBreakdown' => $this->buildTopBreakdown(),
            'termTrends' => $this->buildTermTrends(),
            'thresholds' => $thresholds,
            'termOptions' => $termOptions,
            'departmentOptions' => app(DepartmentDirectory::class)->options(),
            'isDepartmentScoped' => $this->scopedDepartmentId() !== null,
        ]);
    }

    private function recordExportAudit(string $format, int $rowCount): void
    {
        app(SecurityAuditService::class)->record(
            module: 'reports',
            action: 'reports.exported',
            actor: auth()->user(),
            context: [
                'format' => $format,
                'tab' => $this->tab,
                'term_filter' => $this->termFilter,
                'department_filter' => $this->effectiveDepartmentFilter(),
                'status_filter' => $this->statusFilter,
                'row_count' => $rowCount,
            ],
        );
    }

    /**
     * @return array{gratis: float, fellowship: int, caregroup: int, devotion: int}
     */
    private function complianceThresholds(): array
    {
        $termId = $this->resolveTermId();
        $ruleSet = $termId !== null
            ? ScholarshipRuleSet::forTermAndPurpose($termId, 'renewal')
            : null;

        $ruleSet ??= ScholarshipRuleSet::query()
            ->active()
            ->whereNull('academic_term_id')
            ->whereNull('purpose')
            ->orderByDesc('version')
            ->first();

        return [
            'gratis' => (float) ($ruleSet?->gratis_required_hours ?? StudentComplianceService::MIN_GRATIS_HOURS),
            'fellowship' => (int) ($ruleSet?->fellowship_required_count ?? StudentComplianceService::MIN_FELLOWSHIP_COUNT),
            'caregroup' => (int) ($ruleSet?->caregroup_required_count ?? StudentComplianceService::MIN_CAREGROUP_COUNT),
            'devotion' => (int) ($ruleSet?->devotion_required_months ?? StudentComplianceService::MAX_DEVOTION_MONTHS),
        ];
    }

    /**
     * @param  array{gratis: float, fellowship: int, caregroup: int, devotion: int}  $thresholds
     * @return array<int, string>
     */
    public function missingRequirementsFor(User $scholar, array $thresholds): array
    {
        $missing = [];
        $gratis = (float) ($scholar->gratis_hours_sum_hours ?? 0);
        $fellowship = (int) ($scholar->fellowship_attended_count ?? 0);
        $caregroup = (int) ($scholar->caregroup_attended_count ?? 0);
        $devotion = (int) ($scholar->devotion_approved_count ?? 0);
        $grades = (int) ($scholar->grade_slips_count ?? 0);

        if ($gratis < $thresholds['gratis']) {
            $missing[] = sprintf('Gratis (%s/%s hrs)', number_format($gratis, 1), number_format($thresholds['gratis'], 0));
        }
        if ($fellowship < $thresholds['fellowship']) {
            $missing[] = sprintf('Fellowship (%d/%d)', $fellowship, $thresholds['fellowship']);
        }
        if ($caregroup < $thresholds['caregroup']) {
            $missing[] = sprintf('Caregroup (%d/%d)', $caregroup, $thresholds['caregroup']);
        }
        if ($devotion < $thresholds['devotion']) {
            $missing[] = sprintf('Devotion (%d/%d)', $devotion, $thresholds['devotion']);
        }
        if ($grades < 1) {
            $missing[] = 'Grade Slip';
        }

        return $missing;
    }

    /**
     * @return Collection<int, User>
     */
    private function atRiskScholarsCollection(?Collection $activeScholars = null): Collection
    {
        $thresholds = $this->complianceThresholds();
        $scholars = $activeScholars ?? $this->complianceQuery()->where('status', 'active')->get();

        return $scholars
            ->filter(fn (User $scholar): bool => $this->missingRequirementsFor($scholar, $thresholds) !== [])
            ->values();
    }

    private function paginateCollection(Collection $items): LengthAwarePaginator
    {
        $page = $this->getPage();
        $slice = $items->slice(($page - 1) * $this->perPage, $this->perPage)->values();

        return new LengthAwarePaginator(
            $slice,
            $items->count(),
            $this->perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()],
        );
    }

    /**
     * @param  array{gratis: float, fellowship: int, caregroup: int, devotion: int}  $thresholds
     * @return array<int, array{label: string, completed: int, total: int, percent: float}>
     */
    private function buildComplianceBottlenecks(array $thresholds, ?Collection $activeScholars = null): array
    {
        $scholars = $activeScholars ?? $this->complianceQuery()->where('status', 'active')->get();
        $total = $scholars->count();

        $metrics = [
            ['label' => 'Gratis Hours', 'completed' => $scholars->filter(fn (User $s): bool => (float) ($s->gratis_hours_sum_hours ?? 0) >= $thresholds['gratis'])->count()],
            ['label' => 'Fellowships', 'completed' => $scholars->filter(fn (User $s): bool => (int) ($s->fellowship_attended_count ?? 0) >= $thresholds['fellowship'])->count()],
            ['label' => 'Caregroup', 'completed' => $scholars->filter(fn (User $s): bool => (int) ($s->caregroup_attended_count ?? 0) >= $thresholds['caregroup'])->count()],
            ['label' => 'Devotion Notebook', 'completed' => $scholars->filter(fn (User $s): bool => (int) ($s->devotion_approved_count ?? 0) >= $thresholds['devotion'])->count()],
            ['label' => 'Grade Slip', 'completed' => $scholars->filter(fn (User $s): bool => (int) ($s->grade_slips_count ?? 0) >= 1)->count()],
        ];

        return collect($metrics)->map(fn (array $m): array => [
            'label' => $m['label'],
            'completed' => $m['completed'],
            'total' => $total,
            'percent' => $total > 0 ? round(($m['completed'] / $total) * 100, 1) : 0.0,
        ])->all();
    }

    /**
     * @param  array{gratis: float, fellowship: int, caregroup: int, devotion: int}  $thresholds
     * @return Collection<int, array{department_name: string, total_scholars: int, compliant_count: int, at_risk_count: int, compliance_rate: float, pending_renewals: int, active_vouchers: int}>
     */
    private function departmentBreakdownCollection(array $thresholds, ?Collection $activeScholars = null): Collection
    {
        $termId = $this->resolveTermId();
        $departmentFilter = $this->effectiveDepartmentFilter();
        $departmentIds = $departmentFilter !== 'all' && is_numeric($departmentFilter)
            ? app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentFilter)
            : null;

        $scholars = $activeScholars ?? $this->complianceQuery()->where('status', 'active')->get();

        $pendingRenewalsByDept = RenewalRequest::query()
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->whereIn('status', ['submitted', 'pending_review', 'pending'])
            ->whereHas('user', fn (Builder $u): Builder => $u->when($departmentIds !== null, fn (Builder $inner): Builder => $inner->whereIn('department_id', $departmentIds)))
            ->with('user:id,department_id')
            ->get()
            ->groupBy(fn (RenewalRequest $req): int => (int) ($req->user?->department_id ?? 0))
            ->map->count();

        $activeVouchersByDept = ScholarshipVoucherIssue::query()
            ->whereIn('status', ['issued', 'active'])
            ->when($termId !== null, fn (Builder $q): Builder => $q->whereHas('renewalRequest', fn (Builder $r): Builder => $r->where('academic_term_id', $termId)))
            ->whereHas('renewalRequest.user', fn (Builder $u): Builder => $u->when($departmentIds !== null, fn (Builder $inner): Builder => $inner->whereIn('department_id', $departmentIds)))
            ->with('renewalRequest.user:id,department_id')
            ->get()
            ->groupBy(fn (ScholarshipVoucherIssue $voucher): int => (int) ($voucher->renewalRequest?->user?->department_id ?? 0))
            ->map->count();

        return $scholars
            ->groupBy(fn (User $scholar): int => (int) ($scholar->department_id ?? 0))
            ->map(function (Collection $deptScholars, int $deptId) use ($thresholds, $pendingRenewalsByDept, $activeVouchersByDept): array {
                $total = $deptScholars->count();
                $atRisk = $deptScholars->filter(fn (User $s): bool => $this->missingRequirementsFor($s, $thresholds) !== [])->count();
                $compliant = max(0, $total - $atRisk);
                $deptName = $deptScholars->first()?->department?->name ?? 'Unassigned';

                return [
                    'department_name' => $deptName,
                    'total_scholars' => $total,
                    'compliant_count' => $compliant,
                    'at_risk_count' => $atRisk,
                    'compliance_rate' => $total > 0 ? round(($compliant / $total) * 100, 1) : 0.0,
                    'pending_renewals' => (int) ($pendingRenewalsByDept->get($deptId, 0)),
                    'active_vouchers' => (int) ($activeVouchersByDept->get($deptId, 0)),
                ];
            })
            ->sortBy('department_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function previousTermFor(?int $termId): ?AcademicTerm
    {
        if ($termId === null) {
            return null;
        }

        $current = AcademicTerm::query()->find($termId);
        if (! $current instanceof AcademicTerm) {
            return null;
        }

        return AcademicTerm::query()
            ->where(function (Builder $q) use ($current): void {
                $q->where('academic_year_start', '<', $current->academic_year_start)
                    ->orWhere(function (Builder $sameYear) use ($current): void {
                        $sameYear->where('academic_year_start', $current->academic_year_start)
                            ->where('id', '<', $current->id);
                    });
            })
            ->orderByDesc('academic_year_start')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @param  array{gratis: float, fellowship: int, caregroup: int, devotion: int}  $thresholds
     * @return array<int, array{label: string, value: string, hint: string, icon: string, iconClass: string}>
     */
    private function buildAnalyticsSummary(array $thresholds, ?Collection $activeScholars = null): array
    {
        $termId = $this->resolveTermId();
        $departmentFilter = $this->effectiveDepartmentFilter();
        $departmentIds = $departmentFilter !== 'all' && is_numeric($departmentFilter)
            ? app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentFilter)
            : null;

        $activeScholars ??= $this->complianceQuery()->where('status', 'active')->get();
        $activeScholarCount = $activeScholars->count();
        $compliantScholarCount = $activeScholars
            ->filter(fn (User $scholar): bool => $this->missingRequirementsFor($scholar, $thresholds) === [])
            ->count();
        $overallComplianceRate = $activeScholarCount > 0
            ? round(($compliantScholarCount / $activeScholarCount) * 100, 1).'%'
            : '0%';

        $renewals = RenewalRequest::query()
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->when($departmentIds !== null, fn (Builder $q): Builder => $q->whereHas('user', fn (Builder $u): Builder => $u->whereIn('department_id', $departmentIds)));

        $totalRenewals = (clone $renewals)->count();
        $approvedRenewals = (clone $renewals)->where('status', 'approved')->count();
        $rejectedRenewals = (clone $renewals)->where('status', 'rejected')->count();
        $pendingRenewals = (clone $renewals)->whereIn('status', ['submitted', 'pending_review', 'pending'])->count();
        $approvalRateNumeric = $totalRenewals > 0 ? round(($approvedRenewals / $totalRenewals) * 100, 1) : 0.0;
        $approvalRate = $totalRenewals > 0 ? $approvalRateNumeric.'%' : '0%';

        $reviewedSamples = (clone $renewals)
            ->whereNotNull('reviewed_at')
            ->get(['submitted_at', 'created_at', 'reviewed_at'])
            ->map(function (RenewalRequest $req): ?int {
                $start = $req->submitted_at ?? $req->created_at;
                if ($start === null || $req->reviewed_at === null) {
                    return null;
                }

                $seconds = $start->diffInSeconds($req->reviewed_at, false);

                return $seconds >= 0 ? (int) $seconds : null;
            })
            ->filter(fn (?int $sec): bool => $sec !== null)
            ->values();

        $avgTurnaroundLabel = '—';
        if ($reviewedSamples->isNotEmpty()) {
            $avgHours = ((float) $reviewedSamples->avg()) / 3600;
            $avgTurnaroundLabel = $avgHours >= 48
                ? round($avgHours / 24, 1).' days'
                : ($avgHours < 1 ? '< 1 hr' : round($avgHours, 1).' hrs');
        }

        $overdueCutoff = now()->subDays(3);
        $reviewMetrics = app(ScholarshipReviewMetrics::class);
        $overdueRenewals = $reviewMetrics->overdue(clone $renewals, $overdueCutoff)->count();

        $overdueUpdating = $reviewMetrics->overdue(UpdatingApplication::query()
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->when($departmentIds !== null, fn (Builder $q): Builder => $q->whereHas('user', fn (Builder $u): Builder => $u->whereIn('department_id', $departmentIds))),
            $overdueCutoff,
        )->count();
        $overdueTotal = $overdueRenewals + $overdueUpdating;

        $vouchersBase = ScholarshipVoucherIssue::query()
            ->when($termId !== null, fn (Builder $q): Builder => $q->whereHas('renewalRequest', fn (Builder $r): Builder => $r->where('academic_term_id', $termId)))
            ->when($departmentIds !== null, fn (Builder $q): Builder => $q->whereHas('renewalRequest.user', fn (Builder $u): Builder => $u->whereIn('department_id', $departmentIds)));

        $vouchersIssued = (clone $vouchersBase)->count();
        $vouchersRedeemed = (clone $vouchersBase)->where('status', 'redeemed')->count();
        $redemptionRate = $vouchersIssued > 0 ? round(($vouchersRedeemed / $vouchersIssued) * 100, 1).'%' : '0%';

        $approvalHint = "{$approvedRenewals} of {$totalRenewals} approved";
        $voucherHint = 'Issued in selected term scope';

        $previousTerm = $this->previousTermFor($termId);
        if ($previousTerm instanceof AcademicTerm) {
            $prevRenewals = RenewalRequest::query()
                ->where('academic_term_id', $previousTerm->id)
                ->when($departmentIds !== null, fn (Builder $q): Builder => $q->whereHas('user', fn (Builder $u): Builder => $u->whereIn('department_id', $departmentIds)));
            $prevTotal = (clone $prevRenewals)->count();
            $prevApproved = (clone $prevRenewals)->where('status', 'approved')->count();
            if ($prevTotal > 0) {
                $prevRate = round(($prevApproved / $prevTotal) * 100, 1);
                $delta = round($approvalRateNumeric - $prevRate, 1);
                $sign = $delta >= 0 ? '+' : '';
                $approvalHint .= " · prev term {$prevRate}% ({$sign}{$delta}%)";
            }

            $prevVouchers = ScholarshipVoucherIssue::query()
                ->whereHas('renewalRequest', fn (Builder $r): Builder => $r->where('academic_term_id', $previousTerm->id))
                ->when($departmentIds !== null, fn (Builder $q): Builder => $q->whereHas('renewalRequest.user', fn (Builder $u): Builder => $u->whereIn('department_id', $departmentIds)))
                ->count();
            $voucherHint = 'Prev term: '.number_format($prevVouchers);
        }

        return [
            ['label' => 'Overall Compliance Rate', 'value' => $overallComplianceRate, 'hint' => "{$compliantScholarCount} of {$activeScholarCount} active scholars complete", 'icon' => 'shield-check', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Renewal Approval Rate', 'value' => $approvalRate, 'hint' => $approvalHint, 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Avg Review Turnaround', 'value' => $avgTurnaroundLabel, 'hint' => $reviewedSamples->isNotEmpty() ? 'Across '.$reviewedSamples->count().' reviewed renewal(s)' : 'No reviewed renewals in scope', 'icon' => 'clock', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Overdue Reviews (≥ 3d)', 'value' => number_format($overdueTotal), 'hint' => "{$overdueRenewals} renewal · {$overdueUpdating} updating", 'icon' => 'exclamation-triangle', 'iconClass' => 'bg-rose-500/15 text-rose-600 dark:text-rose-400'],
            ['label' => 'Pending Reviews', 'value' => number_format($pendingRenewals), 'hint' => 'Awaiting reviewer / head action', 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
            ['label' => 'Action-Required / Rejected', 'value' => number_format($rejectedRenewals), 'hint' => 'Returned with remarks', 'icon' => 'x-circle', 'iconClass' => 'bg-rose-500/15 text-rose-600 dark:text-rose-400'],
            ['label' => 'Vouchers Generated', 'value' => number_format($vouchersIssued), 'hint' => $voucherHint, 'icon' => 'ticket', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Voucher Redemption Rate', 'value' => $redemptionRate, 'hint' => "{$vouchersRedeemed} of {$vouchersIssued} redeemed", 'icon' => 'sparkles', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ];
    }

    /**
     * @return array<int, array{label: string, submitted: int, approved: int, approval_rate: float}>
     */
    private function buildTermTrends(): array
    {
        $departmentFilter = $this->effectiveDepartmentFilter();
        $departmentIds = $departmentFilter !== 'all' && is_numeric($departmentFilter)
            ? app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentFilter)
            : null;

        $terms = AcademicTerm::query()
            ->orderByDesc('academic_year_start')
            ->orderByDesc('id')
            ->limit(6)
            ->get(['id', 'academic_year_start', 'academic_year_end', 'semester'])
            ->reverse()
            ->values();

        return $terms->map(function (AcademicTerm $term) use ($departmentIds): array {
            $base = RenewalRequest::query()
                ->where('academic_term_id', $term->id)
                ->when($departmentIds !== null, fn (Builder $q): Builder => $q->whereHas('user', fn (Builder $u): Builder => $u->whereIn('department_id', $departmentIds)));

            $submitted = (clone $base)->count();
            $approved = (clone $base)->where('status', 'approved')->count();

            return [
                'label' => sprintf('%d-%02d · %s', $term->academic_year_start, $term->academic_year_end % 100, $term->semester),
                'submitted' => $submitted,
                'approved' => $approved,
                'approval_rate' => $submitted > 0 ? round(($approved / $submitted) * 100, 1) : 0.0,
            ];
        })->all();
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    private function buildTopBreakdown(): array
    {
        $termId = $this->resolveTermId();
        $departmentFilter = $this->effectiveDepartmentFilter();
        $departmentIds = $departmentFilter !== 'all' && is_numeric($departmentFilter)
            ? app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentFilter)
            : null;

        return RenewalRequest::query()
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->when($departmentIds !== null, fn (Builder $q): Builder => $q->whereHas('user', fn (Builder $u): Builder => $u->whereIn('department_id', $departmentIds)))
            ->where('status', 'rejected')
            ->whereNotNull('notes')
            ->where('notes', '!=', '')
            ->selectRaw('notes as label, COUNT(*) as total')
            ->groupBy('notes')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => [
                'label' => (string) $row->label,
                'value' => (int) $row->total,
            ])
            ->all();
    }

    /**
     * @return array<int, array{label: string, value: int, icon: string, iconClass: string}>
     */
    private function buildStats(?Collection $activeScholars = null): array
    {
        if ($this->tab === 'at_risk') {
            $activeCount = $activeScholars !== null
                ? $activeScholars->count()
                : $this->complianceQuery()->where('status', 'active')->count();
            $atRiskCount = $this->atRiskScholarsCollection($activeScholars)->count();
            $readyCount = max(0, $activeCount - $atRiskCount);

            return [
                ['label' => 'Active scholars', 'value' => $activeCount, 'icon' => 'users', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                ['label' => 'Ready (Complete)', 'value' => $readyCount, 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                ['label' => 'At-Risk / Incomplete', 'value' => $atRiskCount, 'icon' => 'exclamation-triangle', 'iconClass' => 'bg-rose-500/15 text-rose-600 dark:text-rose-400'],
            ];
        }

        if ($this->tab === 'department_breakdown') {
            $rows = $this->departmentBreakdownCollection($this->complianceThresholds(), $activeScholars);

            return [
                ['label' => 'Departments', 'value' => $rows->count(), 'icon' => 'building-office-2', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                ['label' => 'Fully Compliant', 'value' => (int) $rows->sum('compliant_count'), 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                ['label' => 'At-Risk / Incomplete', 'value' => (int) $rows->sum('at_risk_count'), 'icon' => 'exclamation-triangle', 'iconClass' => 'bg-rose-500/15 text-rose-600 dark:text-rose-400'],
            ];
        }

        if ($this->tab === 'applications') {
            $base = $this->applicationsQuery();

            return [
                ['label' => 'Total applications', 'value' => (clone $base)->count(), 'icon' => 'document-text', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                ['label' => 'Approved', 'value' => (clone $base)->where('status', 'approved')->count(), 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                ['label' => 'Pending / In Review', 'value' => (clone $base)->whereIn('status', ['submitted', 'pending_review', 'pending'])->count(), 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
            ];
        }

        if ($this->tab === 'vouchers') {
            $base = $this->vouchersQuery();

            return [
                ['label' => 'Total vouchers', 'value' => (clone $base)->count(), 'icon' => 'ticket', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                ['label' => 'Issued', 'value' => (clone $base)->where('status', 'issued')->count(), 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                ['label' => 'Redeemed', 'value' => (clone $base)->where('status', 'redeemed')->count(), 'icon' => 'sparkles', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
            ];
        }

        if ($this->tab === 'attendance') {
            $base = $this->attendanceQuery();

            return [
                ['label' => 'Total logs', 'value' => (clone $base)->count(), 'icon' => 'clipboard-document-list', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
                ['label' => 'Completed (Timed Out)', 'value' => (clone $base)->whereNotNull('time_out')->count(), 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
                ['label' => 'Open (No Time Out)', 'value' => (clone $base)->whereNull('time_out')->count(), 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
            ];
        }

        $base = $this->complianceQuery();

        return [
            ['label' => 'Total scholars', 'value' => (clone $base)->count(), 'icon' => 'users', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Active scholars', 'value' => (clone $base)->where('status', 'active')->count(), 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
            ['label' => 'Inactive scholars', 'value' => (clone $base)->where('status', '!=', 'active')->count(), 'icon' => 'pause-circle', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        ];
    }

    private function resolveTermId(): ?int
    {
        if ($this->termFilter === 'all') {
            return null;
        }

        if ($this->termFilter === 'active') {
            return AcademicTerm::query()->where('is_active', true)->value('id');
        }

        return is_numeric($this->termFilter) ? (int) $this->termFilter : null;
    }

    private function complianceQuery(): Builder
    {
        $search = trim($this->search);
        $termId = $this->resolveTermId();

        $departmentFilter = $this->effectiveDepartmentFilter();

        return User::query()
            ->whereHas('roles', fn (Builder $q): Builder => $q->where('name', 'student'))
            ->with('department:id,name')
            ->withSum(['gratisHours as gratis_hours_sum_hours' => fn (Builder $q): Builder => $q->when($termId !== null, fn (Builder $inner): Builder => $inner->where('academic_term_id', $termId))], 'hours')
            ->withCount([
                'fellowshipAttendances as fellowship_attended_count' => fn (Builder $q): Builder => $q->where('attended', true)->when($termId !== null, fn (Builder $inner): Builder => $inner->forTerm($termId)),
                'caregroupAttendances as caregroup_attended_count' => fn (Builder $q): Builder => $q->where('attended', true)->when($termId !== null, fn (Builder $inner): Builder => $inner->where('academic_term_id', $termId)),
                'devotionNotebooks as devotion_approved_count' => fn (Builder $q): Builder => $q->where('status', 'approved')->when($termId !== null, fn (Builder $inner): Builder => $inner->where('academic_term_id', $termId)),
                'gradeSlipSubmissions as grade_slips_count' => fn (Builder $q): Builder => $q->when($termId !== null, fn (Builder $inner): Builder => $inner->where('academic_term_id', $termId)),
            ])
            ->when($termId !== null, fn (Builder $q): Builder => $q->whereHas('academicTerms', fn (Builder $t): Builder => $t->whereKey($termId)))
            ->when($departmentFilter !== 'all' && is_numeric($departmentFilter), fn (Builder $q): Builder => $q->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentFilter)))
            ->when($this->statusFilter !== 'all', fn (Builder $q): Builder => $q->where('status', $this->statusFilter))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('user_code', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name');
    }

    private function applicationsQuery(): Builder
    {
        $search = trim($this->search);
        $termId = $this->resolveTermId();
        $model = $this->applicationType === 'updating' ? UpdatingApplication::class : RenewalRequest::class;

        $departmentFilter = $this->effectiveDepartmentFilter();

        return $model::query()
            ->with(['user:id,name,user_code,department_id', 'user.department:id,name', 'academicTerm:id,academic_year_start,academic_year_end,semester'])
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->when($departmentFilter !== 'all' && is_numeric($departmentFilter), fn (Builder $q): Builder => $q->whereHas('user', fn (Builder $u): Builder => $u->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentFilter))))
            ->when($this->statusFilter !== 'all', fn (Builder $q): Builder => $q->where('status', $this->statusFilter))
            ->when($search !== '', fn (Builder $q): Builder => $q->whereHas('user', fn (Builder $u): Builder => $u->where('name', 'like', "%{$search}%")->orWhere('user_code', 'like', "%{$search}%")))
            ->latest('created_at');
    }

    private function vouchersQuery(): Builder
    {
        $search = trim($this->search);
        $termId = $this->resolveTermId();

        $departmentFilter = $this->effectiveDepartmentFilter();

        return app(ScholarshipVoucherService::class)
            ->searchQuery($search)
            ->with(['renewalRequest.user:id,name,user_code,department_id', 'renewalRequest.user.department:id,name', 'renewalRequest.academicTerm:id,academic_year_start,academic_year_end,semester'])
            ->when($termId !== null, fn (Builder $q): Builder => $q->whereHas('renewalRequest', fn (Builder $r): Builder => $r->where('academic_term_id', $termId)))
            ->when($departmentFilter !== 'all' && is_numeric($departmentFilter), fn (Builder $q): Builder => $q->whereHas('renewalRequest.user', fn (Builder $u): Builder => $u->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentFilter))))
            ->when($this->statusFilter !== 'all', fn (Builder $q): Builder => $q->where('status', $this->statusFilter))
            ->latest('issued_at');
    }

    private function attendanceQuery(): Builder
    {
        $search = trim($this->search);
        $termId = $this->resolveTermId();

        $departmentFilter = $this->effectiveDepartmentFilter();

        return AttendanceLog::query()
            ->with(['user:id,name,user_code,department_id', 'user.department:id,name'])
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->when($departmentFilter !== 'all' && is_numeric($departmentFilter), fn (Builder $q): Builder => $q->whereHas('user', fn (Builder $u): Builder => $u->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentFilter))))
            ->when($this->statusFilter !== 'all', fn (Builder $q): Builder => $q->where('status', $this->statusFilter))
            ->when($this->fromDate !== '', fn (Builder $q): Builder => $q->whereDate('log_date', '>=', $this->fromDate))
            ->when($this->toDate !== '', fn (Builder $q): Builder => $q->whereDate('log_date', '<=', $this->toDate))
            ->when($search !== '', fn (Builder $q): Builder => $q->whereHas('user', fn (Builder $u): Builder => $u->where('name', 'like', "%{$search}%")->orWhere('user_code', 'like', "%{$search}%")))
            ->latest('log_date')
            ->latest('id');
    }

    /**
     * @return Collection<int, array{student_id: int, student_code: string, student_name: string, required: int, rendered: float, remaining: float, percent: int, is_complete: bool, status_label: string}>
     */
    private function departmentDutySummaryCollection(): Collection
    {
        $scopedDepartmentId = $this->scopedDepartmentId();
        if ($scopedDepartmentId === null || $scopedDepartmentId === 0) {
            return collect();
        }

        $departmentIds = app(DepartmentDirectory::class)->departmentIdsFor($scopedDepartmentId);
        if ($departmentIds === []) {
            return collect();
        }

        $termId = $this->resolveTermId();
        $search = trim($this->search);
        $requiredHours = (int) (ScholarshipRuleSet::current()?->gratis_required_hours ?? 60);

        $schedules = EmployeeDutySchedule::query()
            ->with('student:id,name,user_code')
            ->whereIn('department_id', $departmentIds)
            ->where('status', '!=', 'cancelled')
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->when($search !== '', fn (Builder $q): Builder => $q->whereHas('student', fn (Builder $u): Builder => $u->where('name', 'like', "%{$search}%")->orWhere('user_code', 'like', "%{$search}%")))
            ->get()
            ->unique('student_id')
            ->values();

        $studentIds = $schedules->pluck('student_id')->all();
        if ($studentIds === []) {
            return collect();
        }

        $hoursByStudent = GratisHour::query()
            ->whereIn('user_id', $studentIds)
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->selectRaw('user_id, COALESCE(SUM(hours), 0) as total_hours')
            ->groupBy('user_id')
            ->pluck('total_hours', 'user_id');

        return $schedules
            ->map(function (EmployeeDutySchedule $schedule) use ($hoursByStudent, $requiredHours): array {
                $rendered = round((float) ($hoursByStudent->get($schedule->student_id) ?? 0), 2);
                $remaining = round(max(0, $requiredHours - $rendered), 2);
                $percent = $requiredHours > 0
                    ? min(100, (int) round(($rendered / $requiredHours) * 100))
                    : 0;
                $isComplete = $rendered >= $requiredHours;
                $statusLabel = $isComplete
                    ? 'Complete'
                    : ($percent >= 50 ? 'In Progress' : 'Behind');

                return [
                    'student_id' => $schedule->student_id,
                    'student_code' => (string) ($schedule->student?->user_code ?? '—'),
                    'student_name' => (string) ($schedule->student?->name ?? 'Unknown Scholar'),
                    'required' => $requiredHours,
                    'rendered' => $rendered,
                    'remaining' => $remaining,
                    'percent' => $percent,
                    'is_complete' => $isComplete,
                    'status_label' => $statusLabel,
                ];
            })
            ->sortBy('percent')
            ->values();
    }

    private function departmentDutyLogsQuery(): Builder
    {
        $scopedDepartmentId = $this->scopedDepartmentId();
        if ($scopedDepartmentId === null || $scopedDepartmentId === 0) {
            return AttendanceLog::query()->whereRaw('1 = 0');
        }

        $departmentIds = app(DepartmentDirectory::class)->departmentIdsFor($scopedDepartmentId);
        if ($departmentIds === []) {
            return AttendanceLog::query()->whereRaw('1 = 0');
        }

        $search = trim($this->search);
        $termId = $this->resolveTermId();

        return AttendanceLog::query()
            ->with(['user:id,name,user_code'])
            ->whereHas('user', fn (Builder $u): Builder => $u->whereIn(
                'id',
                EmployeeDutySchedule::query()
                    ->select('student_id')
                    ->whereIn('department_id', $departmentIds)
                    ->where('status', '!=', 'cancelled')
                    ->when($termId !== null, fn (Builder $sq): Builder => $sq->where('academic_term_id', $termId))
            ))
            ->whereDoesntHave('scanner.scholarshipScannerAssignments')
            ->where(function (Builder $inner): void {
                $inner->whereNotNull('scanner_user_id')
                    ->orWhereDoesntHave('recorder.scholarshipScannerAssignments');
            })
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->when($this->statusFilter !== 'all', fn (Builder $q): Builder => $q->where('status', $this->statusFilter))
            ->when($this->fromDate !== '', fn (Builder $q): Builder => $q->whereDate('log_date', '>=', $this->fromDate))
            ->when($this->toDate !== '', fn (Builder $q): Builder => $q->whereDate('log_date', '<=', $this->toDate))
            ->when($search !== '', fn (Builder $q): Builder => $q->whereHas('user', fn (Builder $u): Builder => $u->where('name', 'like', "%{$search}%")->orWhere('user_code', 'like', "%{$search}%")))
            ->latest('log_date')
            ->latest('id');
    }
}
