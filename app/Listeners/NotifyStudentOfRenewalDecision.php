<?php

namespace App\Listeners;

use App\Events\RenewalApproved;
use App\Events\RenewalRejected;
use App\Notifications\StudentPortalNotification;

class NotifyStudentOfRenewalDecision
{
    public function handle(RenewalApproved|RenewalRejected $event): void
    {
        $approved = $event instanceof RenewalApproved;
        $event->student->notify(new StudentPortalNotification(
            title: $approved ? 'Renewal approved' : 'Renewal request update',
            message: $approved
                ? 'Your renewal request has been approved. Your voucher is ready to view.'
                : 'Your renewal request was not approved. Review the reason and contact the Scholarship Office if you need help: '.$event->reason,
            url: $approved ? route('student.vouchers') : route('student.renewal'),
            icon: $approved ? 'ticket' : 'document-text',
        ));
    }
}
