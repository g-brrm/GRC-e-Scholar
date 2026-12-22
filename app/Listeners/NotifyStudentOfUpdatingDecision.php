<?php

namespace App\Listeners;

use App\Events\UpdatingApproved;
use App\Events\UpdatingRejected;
use App\Notifications\StudentPortalNotification;

class NotifyStudentOfUpdatingDecision
{
    public function handle(UpdatingApproved|UpdatingRejected $event): void
    {
        $approved = $event instanceof UpdatingApproved;
        $event->student->notify(new StudentPortalNotification(
            title: $approved ? 'Updating application approved' : 'Updating application update',
            message: $approved
                ? 'Your Updating application has been approved.'
                : 'Your Updating application was not approved. Review the reason and contact the Scholarship Office if you need help: '.$event->reason,
            url: route('student.applications'),
            icon: $approved ? 'check-circle' : 'document-text',
        ));
    }
}
