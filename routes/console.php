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

Schedule::command('scholarship:auto-approve-ready')
    ->hourly()
    ->timezone(config('app.display_timezone', config('app.timezone')))
    ->withoutOverlapping()
    ->name('scholarship-auto-approve-ready');

Schedule::command('scholarship:nudge-incomplete')
    ->daily()
    ->timezone(config('app.display_timezone', config('app.timezone')))
    ->withoutOverlapping()
    ->name('scholarship-nudge-incomplete');
