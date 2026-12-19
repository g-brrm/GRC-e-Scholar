<?php

namespace App\Console\Commands;

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\RenewalRequest;
use App\Models\ScholarshipCycle;
use App\Services\ScholarshipReviewService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class AutoApproveReadyRenewalsCommand extends Command
{
    protected $signature = 'scholarship:auto-approve-ready';

    protected $description = 'Auto-approve pending Renewal requests in cycles with auto_approve_renewal enabled when 100% compliant and documents are verified.';

    public function handle(ScholarshipReviewService $reviewService): int
    {
        $cycleIds = ScholarshipCycle::query()
            ->where('purpose', ScholarshipApplicationPurpose::Renewal->value)
            ->where('is_active', true)
            ->where('auto_approve_renewal', true)
            ->pluck('id');

        if ($cycleIds->isEmpty()) {
            $this->info('No active Renewal cycles have auto-approval enabled.');

            return self::SUCCESS;
        }

        $chunkSize = max(1, (int) config('scholarship.auto_approve.sweep_chunk_size', 100));
        $approved = 0;
        $skipped = 0;

        RenewalRequest::query()
            ->whereIn('scholarship_cycle_id', $cycleIds)
            ->whereIn('status', ['submitted', 'pending_review'])
            ->with(['scholarshipCycle', 'scholarshipRuleSet', 'renewalDocuments', 'user'])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($requests) use ($reviewService, &$approved, &$skipped): void {
                foreach ($requests as $request) {
                    try {
                        $reviewService->autoApproveRenewal($request);
                        $approved++;
                    } catch (ValidationException) {
                        $skipped++;
                    }
                }
            }, 'id');

        $this->info("Auto-approved {$approved} ready Renewal requests ({$skipped} skipped).");

        return self::SUCCESS;
    }
}
