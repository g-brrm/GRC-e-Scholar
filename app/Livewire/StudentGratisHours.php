<?php

namespace App\Livewire;

use App\Models\AcademicTerm;
use App\Services\StudentComplianceService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;

#[Title('My Gratis Hours')]
class StudentGratisHours extends StudentBaseComponent
{
    public function render(): View
    {
        $service = app(StudentComplianceService::class);
        $user = auth()->user();
        $termId = AcademicTerm::activeId();

        if ($termId === null) {
            $breakdown = [
                'totalHours' => 0.0,
                'verifiedHours' => 0.0,
                'regularDuty' => ['hours' => 0.0, 'verifiedHours' => 0.0],
                'advanceDuty' => ['hours' => 0.0, 'verifiedHours' => 0.0],
                'beadleCredits' => ['hours' => 0.0, 'verifiedHours' => 0.0],
                'entries' => collect(),
            ];
            $status = 'not_started';
        } else {
            $breakdown = $service->gratisHourBreakdown($user, $termId);
            $totalHours = $breakdown['totalHours'];
            $verifiedHours = $breakdown['verifiedHours'];

            $status = match (true) {
                $totalHours == 0.0 => 'not_started',
                $verifiedHours >= StudentComplianceService::MIN_GRATIS_HOURS => 'complete',
                $totalHours >= StudentComplianceService::MIN_GRATIS_HOURS => 'pending_verification',
                default => 'in_progress',
            };
        }

        return view('livewire.student-gratis-hours', [
            'gratisStatus' => $status,
            'totalGratisHours' => (int) $breakdown['totalHours'],
            'verifiedHours' => (int) $breakdown['verifiedHours'],
            'regularDuty' => $breakdown['regularDuty'],
            'advanceDuty' => $breakdown['advanceDuty'],
            'beadleCredits' => $breakdown['beadleCredits'],
            'entries' => $breakdown['entries'],
            'requiredHours' => StudentComplianceService::MIN_GRATIS_HOURS,
        ]);
    }
}
