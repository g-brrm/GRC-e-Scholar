<?php

namespace App\Console\Commands;

use App\Models\ScholarshipVoucherIssue;
use App\Notifications\StudentPortalNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

class RemindExpiringVouchersCommand extends Command
{
    protected $signature = 'scholarship:vouchers:remind-expiring {--days=3 : Notify scholars whose issued voucher expires within this many days}';

    protected $description = 'Send idempotent pre-expiry reminders for issued scholarship vouchers nearing expiration.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->addDays($days);
        $sent = 0;

        ScholarshipVoucherIssue::query()
            ->with('renewalRequest.user')
            ->where('status', 'issued')
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($issues) use ($days, &$sent): void {
                foreach ($issues as $issue) {
                    $student = $issue->renewalRequest?->user;

                    if ($student === null) {
                        continue;
                    }

                    $cacheKey = "scholarship_voucher_expiry_nudge:{$issue->id}:{$days}";

                    if (! Cache::add($cacheKey, true, now()->addDays($days + 2))) {
                        continue;
                    }

                    $expiryDate = $issue->expires_at->timezone(config('app.display_timezone', 'Asia/Manila'))->format('M d, Y');

                    try {
                        $student->notify(new StudentPortalNotification(
                            title: 'Scholarship Voucher Expiring Soon',
                            message: "Your issued scholarship voucher expires on {$expiryDate}. Please claim or redeem it before expiry.",
                            url: route('student.vouchers'),
                            icon: 'clock',
                        ));
                        $sent++;
                    } catch (Throwable $exception) {
                        Cache::forget($cacheKey);
                        report($exception);
                    }
                }
            }, 'id');

        $this->info("Sent {$sent} voucher pre-expiry reminder(s).");

        return self::SUCCESS;
    }
}
