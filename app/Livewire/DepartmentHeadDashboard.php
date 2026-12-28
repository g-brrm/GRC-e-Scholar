<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\EmployeeDutySchedule;
use App\Models\GratisHour;
use App\Models\ScholarshipRuleSet;
use App\Services\DepartmentDirectory;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Department Head Dashboard')]
class DepartmentHeadDashboard extends Component
{
    public function mount(): void
    {
        $user = auth()->user();

        abort_unless($user?->hasRole('department_head'), 403);
    }

    public function render(): View
    {
        $user = auth()->user();
        $tz = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $today = Carbon::now($tz);
        $todayStartUtc = $today->copy()->startOfDay()->utc();
        $todayEndUtc = $today->copy()->endOfDay()->utc();
        $todayDate = $today->toDateString();
        $upcomingEndUtc = $today->copy()->addDays(7)->endOfDay()->utc();

        $activeTerm = AcademicTerm::query()->where('is_active', true)->first();
        $requiredHours = (int) (ScholarshipRuleSet::current()?->gratis_required_hours ?? 60);

        $departmentId = $user?->department_id;
        $hasDepartment = $departmentId !== null;
        $departmentIds = $hasDepartment
            ? app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentId)
            : [];

        $todayShifts = collect();
        $upcomingShifts = collect();
        $scholarProgress = collect();
        $timedInCount = 0;
        $pendingOrLateCount = 0;

        if ($hasDepartment && $departmentIds !== []) {
            $rawTodayShifts = EmployeeDutySchedule::query()
                ->with(['student:id,name,user_code', 'employee:id,name'])
                ->whereIn('department_id', $departmentIds)
                ->where('status', '!=', 'cancelled')
                ->whereBetween('starts_at', [$todayStartUtc, $todayEndUtc])
                ->orderBy('starts_at')
                ->get();

            $todayStudentIds = $rawTodayShifts->pluck('student_id')->unique()->values()->all();

            $todayLogsByStudent = $todayStudentIds === []
                ? collect()
                : AttendanceLog::query()
                    ->whereIn('user_id', $todayStudentIds)
                    ->whereDate('log_date', $todayDate)
                    ->whereDoesntHave('scanner.scholarshipScannerAssignments')
                    ->orderByDesc('time_in')
                    ->get()
                    ->groupBy('user_id')
                    ->map(fn (Collection $logs): AttendanceLog => $logs->first());

            $nowUtc = Carbon::now()->utc();

            $todayShifts = $rawTodayShifts->map(function (EmployeeDutySchedule $shift) use ($todayLogsByStudent, $nowUtc, $tz): array {
                /** @var AttendanceLog|null $log */
                $log = $todayLogsByStudent->get($shift->student_id);

                if ($log !== null && $log->time_out !== null) {
                    $statusLabel = 'Done';
                    $statusTone = 'emerald';
                } elseif ($log !== null && $log->time_in !== null) {
                    $statusLabel = 'On duty';
                    $statusTone = 'sky';
                } elseif ($shift->starts_at !== null && $shift->starts_at->lt($nowUtc)) {
                    $statusLabel = 'Late / Missing';
                    $statusTone = 'rose';
                } else {
                    $statusLabel = 'Scheduled';
                    $statusTone = 'zinc';
                }

                return [
                    'id' => $shift->id,
                    'student_name' => $shift->student?->name ?? 'Unknown Scholar',
                    'student_code' => $shift->student?->user_code ?? '—',
                    'supervisor_name' => $shift->employee?->name ?? '—',
                    'window' => ($shift->starts_at?->copy()->setTimezone($tz)->format('g:i A') ?? '—')
                        .' – '
                        .($shift->ends_at?->copy()->setTimezone($tz)->format('g:i A') ?? '—'),
                    'time_in' => $log?->time_in?->copy()->setTimezone($tz)->format('g:i A') ?? '—',
                    'time_out' => $log?->time_out?->copy()->setTimezone($tz)->format('g:i A') ?? '—',
                    'status_label' => $statusLabel,
                    'status_tone' => $statusTone,
                ];
            });

            $timedInCount = $todayShifts->whereIn('status_label', ['On duty', 'Done'])->count();
            $pendingOrLateCount = $todayShifts->whereIn('status_label', ['Late / Missing', 'Scheduled'])->count();

            $upcomingShifts = EmployeeDutySchedule::query()
                ->with(['student:id,name,user_code', 'employee:id,name'])
                ->whereIn('department_id', $departmentIds)
                ->where('status', 'scheduled')
                ->where('starts_at', '>', $todayEndUtc)
                ->where('starts_at', '<=', $upcomingEndUtc)
                ->orderBy('starts_at')
                ->limit(10)
                ->get()
                ->map(fn (EmployeeDutySchedule $shift): array => [
                    'id' => $shift->id,
                    'student_name' => $shift->student?->name ?? 'Unknown Scholar',
                    'student_code' => $shift->student?->user_code ?? '—',
                    'supervisor_name' => $shift->employee?->name ?? '—',
                    'date' => $shift->starts_at?->copy()->setTimezone($tz)->format('M d, D') ?? '—',
                    'window' => ($shift->starts_at?->copy()->setTimezone($tz)->format('g:i A') ?? '—')
                        .' – '
                        .($shift->ends_at?->copy()->setTimezone($tz)->format('g:i A') ?? '—'),
                ]);

            $termStudentSchedules = EmployeeDutySchedule::query()
                ->with('student:id,name,user_code')
                ->whereIn('department_id', $departmentIds)
                ->where('status', '!=', 'cancelled')
                ->when($activeTerm !== null, fn ($q) => $q->where('academic_term_id', $activeTerm->id))
                ->get()
                ->unique('student_id')
                ->values();

            $termStudentIds = $termStudentSchedules->pluck('student_id')->all();

            $hoursByStudent = $termStudentIds === []
                ? collect()
                : GratisHour::query()
                    ->whereIn('user_id', $termStudentIds)
                    ->when($activeTerm !== null, fn ($q) => $q->where('academic_term_id', $activeTerm->id))
                    ->selectRaw('user_id, COALESCE(SUM(hours), 0) as total_hours')
                    ->groupBy('user_id')
                    ->pluck('total_hours', 'user_id');

            $scholarProgress = $termStudentSchedules
                ->map(function (EmployeeDutySchedule $schedule) use ($hoursByStudent, $requiredHours): array {
                    $rendered = (float) ($hoursByStudent->get($schedule->student_id) ?? 0);
                    $percent = $requiredHours > 0
                        ? min(100, (int) round(($rendered / $requiredHours) * 100))
                        : 0;

                    return [
                        'student_id' => $schedule->student_id,
                        'student_name' => $schedule->student?->name ?? 'Unknown Scholar',
                        'student_code' => $schedule->student?->user_code ?? '—',
                        'rendered' => $rendered,
                        'required' => $requiredHours,
                        'percent' => $percent,
                        'is_complete' => $rendered >= $requiredHours,
                    ];
                })
                ->sortBy('percent')
                ->values();
        }

        return view('livewire.department-head-dashboard', [
            'hasDepartment' => $hasDepartment,
            'departmentName' => $user?->department?->name ?? 'Unassigned',
            'activeTermLabel' => $activeTerm !== null
                ? sprintf('AY %d-%d · %s', $activeTerm->academic_year_start, $activeTerm->academic_year_end, $activeTerm->semester)
                : 'No active term',
            'todayDateLabel' => $today->format('l, M d, Y'),
            'todayStats' => [
                'scheduled' => $todayShifts->count(),
                'timed_in' => $timedInCount,
                'pending' => $pendingOrLateCount,
            ],
            'todayShifts' => $todayShifts,
            'upcomingShifts' => $upcomingShifts,
            'scholarProgress' => $scholarProgress,
            'requiredHours' => $requiredHours,
        ]);
    }
}
