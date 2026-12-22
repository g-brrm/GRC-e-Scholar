<?php

namespace App\Console\Commands;

use App\Services\ScholarshipAutomationService;
use Illuminate\Console\Command;

class AutoVerifyReadyScholarshipCommand extends Command
{
    protected $signature = 'scholarship:auto-verify-ready';

    protected $description = 'Auto-verify scholarship applications that pass deterministic policy checks.';

    public function handle(ScholarshipAutomationService $automation): int
    {
        $result = $automation->sweep();

        if ($result['status'] === 'disabled') {
            $this->info('Scholarship automation is disabled. No records were changed.');

            return self::SUCCESS;
        }

        $approved = $result['updating']['approved'] + $result['renewal']['approved'];
        $needsReview = $result['updating']['needs_review'] + $result['renewal']['needs_review'];

        $this->info("Auto-verified {$approved} application(s); {$needsReview} remain in review.");

        return self::SUCCESS;
    }
}
