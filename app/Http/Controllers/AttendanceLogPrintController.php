<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Services\DepartmentDirectory;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AttendanceLogPrintController extends Controller
{
    public function __invoke(Request $request): View
    {
        $this->authorizeAccess();

        $search = (string) $request->query('search', '');
        $departmentFilter = (string) $request->query('department', 'all');
        $typeFilter = (string) $request->query('type', 'all');
        $statusFilter = (string) $request->query('status', 'all');
        $termScope = (string) $request->query('term', 'active');
        $fromDate = (string) $request->query('from', '');
        $toDate = (string) $request->query('to', '');
        $selectedIds = collect(explode(',', (string) $request->query('selected', '')))
            ->map(static fn (string $value): int => (int) trim($value))
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();

        $query = AttendanceLog::query()
            ->with([
                'user:id,name,email,user_code,department_id',
                'user.department:id,name',
                'scanner:id,name',
                'scanner.scholarshipScannerAssignments:id,user_id,area',
                'recorder:id,name',
                'recorder.scholarshipScannerAssignments:id,user_id,area',
                'academicTerm:id,academic_year_start,academic_year_end,semester',
            ])
            ->when(
                $search !== '',
                fn (Builder $builder): Builder => $builder->whereHas('user', function (Builder $userQuery) use ($search): void {
                    $userQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('user_code', 'like', '%'.$search.'%');
                })
            )
            ->when(
                $departmentFilter !== 'all',
                fn (Builder $builder): Builder => $builder->whereHas(
                    'user',
                    fn (Builder $userQuery): Builder => $userQuery->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentFilter))
                )
            )
            ->when(
                $typeFilter !== 'all',
                fn (Builder $builder): Builder => $builder->forScannerType($typeFilter)
            )
            ->when(
                $statusFilter !== 'all',
                fn (Builder $builder): Builder => $builder->where('status', $statusFilter)
            )
            ->when(
                $fromDate !== '',
                fn (Builder $builder): Builder => $builder->whereDate('log_date', '>=', $fromDate)
            )
            ->when(
                $toDate !== '',
                fn (Builder $builder): Builder => $builder->whereDate('log_date', '<=', $toDate)
            );

        $this->applyAccessScope($query);
        $this->applyAcademicTermScope($query, $termScope);

        if ($selectedIds !== []) {
            $query->whereKey($selectedIds);
        }

        $logs = $query
            ->orderByDesc('log_date')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(2000)
            ->get();

        return view('exports.attendance-logs-print', [
            'logs' => $logs,
            'generatedAt' => now(),
            'displayTimezone' => SystemSettings::string('app.display_timezone', 'Asia/Manila'),
            'filters' => [
                'search' => $search,
                'department' => $departmentFilter,
                'type' => $typeFilter,
                'status' => $statusFilter,
                'term' => $termScope,
                'from' => $fromDate,
                'to' => $toDate,
                'selected' => implode(',', $selectedIds),
            ],
        ]);
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();

        abort_unless(
            $user?->can('attendance_logs.manage')
                || $user?->can('attendance.logs.view.all')
                || $user?->can('attendance.logs.view.department')
                || $user?->hasAnyRole(['superadmin', 'admin', 'department_head']),
            403
        );
    }

    private function applyAccessScope(Builder $query): void
    {
        $user = auth()->user();

        if (
            $user?->can('attendance_logs.manage')
            || $user?->can('attendance.logs.view.all')
            || $user?->hasAnyRole(['superadmin', 'admin'])
        ) {
            return;
        }

        if (! ($user?->can('attendance.logs.view.department') || $user?->hasRole('department_head'))) {
            $query->whereRaw('1 = 0');

            return;
        }

        if ($user->department_id === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $departmentIds = app(DepartmentDirectory::class)->departmentIdsFor((int) $user->department_id);
        $query->whereHas('user', fn (Builder $userQuery): Builder => $userQuery->whereIn('department_id', $departmentIds));
    }

    private function applyAcademicTermScope(Builder $query, string $termScope): void
    {
        $user = auth()->user();
        $canViewAllTerms = $user?->hasAnyRole(['superadmin', 'admin'])
            || $user?->can('attendance.logs.view.all')
            || $user?->can('attendance_logs.manage');

        if (! $canViewAllTerms) {
            $termScope = 'active';
        }

        if ($termScope === 'all') {
            return;
        }

        $termId = $termScope === 'active'
            ? AcademicTerm::activeId()
            : $this->selectedTermId($termScope);

        if ($termId === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('academic_term_id', $termId);
    }

    private function selectedTermId(string $termScope): ?int
    {
        if (! str_starts_with($termScope, 'term:')) {
            return null;
        }

        $termId = (int) str_replace('term:', '', $termScope);

        return $termId > 0 ? $termId : null;
    }
}
