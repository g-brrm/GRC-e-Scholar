<?php

namespace App\Listeners;

use App\Events\VoucherIssued;
use App\Events\VoucherRedeemed;
use App\Events\VoucherVoided;
use App\Notifications\StudentPortalNotification;

class NotifyStudentOfVoucherEvent
{
    public function handle(VoucherIssued|VoucherRedeemed|VoucherVoided $event): void
    {
        $title = match (true) {
            $event instanceof VoucherIssued => 'Voucher issued',
            $event instanceof VoucherRedeemed => 'Voucher redeemed',
            default => 'Voucher voided',
        };
        $message = match (true) {
            $event instanceof VoucherIssued => 'Your scholarship voucher is ready to view in the student portal.',
            $event instanceof VoucherRedeemed => 'Your scholarship voucher has been redeemed.',
            default => 'Your scholarship voucher was voided. Reason: '.$event->reason,
        };

        $event->student->notify(new StudentPortalNotification(
            title: $title,
            message: $message,
            url: route('student.vouchers'),
            icon: 'ticket',
        ));
    }
}
