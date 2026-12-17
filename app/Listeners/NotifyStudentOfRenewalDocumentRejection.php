<?php

namespace App\Listeners;

use App\Events\RenewalDocumentRejected;
use App\Notifications\StudentPortalNotification;
use Illuminate\Support\Str;

class NotifyStudentOfRenewalDocumentRejection
{
    public function handle(RenewalDocumentRejected $event): void
    {
        $documentType = Str::headline($event->document->type);
        $event->student->notify(new StudentPortalNotification(
            title: 'Renewal document rejected',
            message: "Your {$documentType} was rejected. Replace it and resubmit the Renewal request. Reason: {$event->reason}",
            url: route('student.renewal'),
            icon: 'document-text',
        ));
    }
}
