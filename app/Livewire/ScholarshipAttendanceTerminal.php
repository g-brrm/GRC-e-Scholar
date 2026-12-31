<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\ScholarshipAttendanceSession;
use App\Services\ScholarshipAttendanceService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Scholarship Attendance Terminal')]
class ScholarshipAttendanceTerminal extends Component
{
    use EnsuresSuperAdminAccess;

    public int|string|null $sessionId = null;

    public string $qrPayload = '';

    public ?string $message = null;

    public string $messageType = 'info';

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess(['scholarship.attendance.scan']);
        if ($this->canUseDirectCaregroupScan()) {
            $this->sessionId = 'caregroup-direct';
        }
    }

    public function scan(ScholarshipAttendanceService $attendanceService): void
    {
        $this->ensureAnyPermissionAccess(['scholarship.attendance.scan']);
        $this->validate([
            'sessionId' => ['required'],
            'qrPayload' => ['required', 'string', 'max:2000'],
        ]);

        try {
            if ((string) $this->sessionId === 'caregroup-direct') {
                $attendanceService->recordCaregroupDirect($this->qrPayload, auth()->user());
                $this->message = 'Caregroup attendance recorded and verified.';
            } else {
                $session = ScholarshipAttendanceSession::query()->findOrFail((int) $this->sessionId);
                $attendanceService->record($this->qrPayload, $session, auth()->user());
                $this->message = 'Attendance recorded.';
            }

            $this->messageType = 'success';
            $this->qrPayload = '';
        } catch (ValidationException $exception) {
            $this->message = $exception->validator->errors()->first() ?: 'The scan could not be recorded.';
            $this->messageType = 'danger';
        }
    }

    public function render()
    {
        $this->ensureAnyPermissionAccess(['scholarship.attendance.scan']);

        $user = auth()->user();
        $isCellLeader = $user?->hasRole('cell_group_leader') ?? false;
        $isPastor = $user?->hasRole('pastor') && ! $isCellLeader;
        $useMobileAppShell = $isCellLeader || $isPastor;
        $layout = $useMobileAppShell ? 'layouts.app' : 'layouts.terminal';

        $todayDate = now('Asia/Manila')->toDateString();
        $weekStart = now('Asia/Manila')->startOfWeek()->toDateString();
        $weekEnd = now('Asia/Manila')->endOfWeek()->toDateString();
        $activeTermId = AcademicTerm::activeId();

        if ($isPastor) {
            $scannerBaseQuery = FellowshipAttendance::query()
                ->where('verified_by', $user?->id)
                ->when($activeTermId, fn ($query) => $query->whereHas('fellowshipSchedule', fn ($schedule) => $schedule->where('academic_term_id', $activeTermId)));

            $todayCount = (clone $scannerBaseQuery)->whereDate('verified_at', $todayDate)->count();
            $weekCount = (clone $scannerBaseQuery)->whereBetween('verified_at', [$weekStart.' 00:00:00', $weekEnd.' 23:59:59'])->count();
            $totalVerifiedCount = (clone $scannerBaseQuery)->whereNotNull('verified_at')->count();
            $recentScans = (clone $scannerBaseQuery)
                ->with(['user:id,name,user_code', 'fellowshipSchedule:id,scheduled_date'])
                ->orderByDesc('verified_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get();
            $recentQueueRoute = route('pastor.fellowship');
        } else {
            $scannerBaseQuery = CaregroupAttendance::query()
                ->where('verified_by', $user?->id)
                ->when($activeTermId, fn ($query) => $query->where('academic_term_id', $activeTermId));

            $todayCount = (clone $scannerBaseQuery)->whereDate('meeting_date', $todayDate)->count();
            $weekCount = (clone $scannerBaseQuery)->whereBetween('meeting_date', [$weekStart, $weekEnd])->count();
            $totalVerifiedCount = (clone $scannerBaseQuery)->whereNotNull('verified_at')->count();
            $recentScans = (clone $scannerBaseQuery)
                ->with('user:id,name,user_code')
                ->orderByDesc('verified_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get();
            $recentQueueRoute = route('admin.queues.caregroup-attendance');
        }

        return view('livewire.scholarship-attendance-terminal', [
            'canUseDirectCaregroup' => $this->canUseDirectCaregroupScan(),
            'isCellLeader' => $useMobileAppShell,
            'recentQueueRoute' => $recentQueueRoute,
            'todayCount' => $todayCount,
            'weekCount' => $weekCount,
            'totalVerifiedCount' => $totalVerifiedCount,
            'recentScans' => $recentScans,
            'sessions' => ScholarshipAttendanceSession::query()
                ->whereHas('scanners', fn ($query) => $query->where('user_id', auth()->id()))
                ->where('status', 'open')
                ->orderBy('opens_at')
                ->get(),
        ])->layout($layout);
    }

    private function canUseDirectCaregroupScan(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isSuperAdmin() || $user->hasRole('cell_group_leader') || $user->hasEffectivePermission('caregroup.attendance.verify'));
    }
}
