<?php

namespace App\Listeners;

use App\Events\StudentDutyAssigned;
use App\Notifications\StudentPortalNotification;

class NotifyStudentOfDutyAssignment
{
    public function handle(StudentDutyAssigned $event): void
    {
        $event->assignment->loadMissing('academicTerm');
        $termLabel = $event->assignment->academicTerm?->label ?? 'your academic term';

        $event->student->notify(new StudentPortalNotification(
            title: 'Duty assignment updated',
            message: 'Your '.$event->assignment->label().' assignment is set for '.$termLabel.'.',
            url: route('student.gratis-hours'),
            icon: 'clipboard-document-check',
        ));
    }
}
