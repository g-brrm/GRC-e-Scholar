<?php

use App\Models\AcademicTerm;
use App\Services\ScholarshipReviewDigestService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn (): int => AcademicTerm::expirePastTerms())
    ->daily()
    ->name('expire-ended-academic-terms');

Artisan::command('scholarship:review-digest', function (ScholarshipReviewDigestService $digest): int {
    $result = $digest->send();
    $this->info("Scholarship review digest sent to {$result['reviewers']} reviewers.");

    return self::SUCCESS;
})->purpose('Send reviewers the daily scholarship queue digest');

Schedule::command('scholarship:review-digest')
    ->daily()
    ->timezone(config('app.display_timezone', config('app.timezone')))
    ->name('scholarship-review-digest');

Schedule::command('scholarship:vouchers:expire')
    ->daily()
    ->timezone(config('app.display_timezone', config('app.timezone')))
    ->withoutOverlapping()
    ->name('scholarship-voucher-expiry');

Schedule::command('scholarship:auto-verify-ready')
    ->hourly()
    ->timezone(config('app.display_timezone', config('app.timezone')))
    ->withoutOverlapping()
    ->name('scholarship-auto-verify-ready');

Schedule::command('scholarship:ai-triage')
    ->hourly()
    ->timezone(config('app.display_timezone', config('app.timezone')))
    ->withoutOverlapping()
    ->when(fn (): bool => (bool) config('services.groq.enabled', false))
    ->name('scholarship-ai-triage');

Schedule::command('scholarship:nudge-incomplete')
    ->daily()
    ->timezone(config('app.display_timezone', config('app.timezone')))
    ->withoutOverlapping()
    ->name('scholarship-nudge-incomplete');

Schedule::command('scholarship:close-ended-sessions')
    ->everyFifteenMinutes()
    ->timezone(config('app.display_timezone', config('app.timezone')))
    ->withoutOverlapping()
    ->name('scholarship-close-ended-sessions');

Schedule::command('scholarship:vouchers:remind-expiring')
    ->daily()
    ->timezone(config('app.display_timezone', config('app.timezone')))
    ->withoutOverlapping()
    ->name('scholarship-vouchers-remind-expiring');

Schedule::command('import:recover-stale-chunks')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->name('import-recover-stale-chunks');

Schedule::command('scholarship:audit-documents')
    ->daily()
    ->timezone(config('app.display_timezone', config('app.timezone')))
    ->withoutOverlapping()
    ->name('scholarship-audit-documents');
