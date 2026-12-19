<?php

namespace App\Listeners;

use App\Events\RenewalReversed;
use App\Notifications\StudentPortalNotification;

class NotifyStudentOfRenewalReversal
{
    public function handle(RenewalReversed $event): void
    {
        $event->student->notify(new StudentPortalNotification(
            title: 'Renewal approval reversed',
            message: 'Your approved Renewal was reversed by the Scholarship Office. Reason: '.$event->reason,
            url: route('student.renewal'),
            icon: 'exclamation-triangle',
        ));
    }
}
