<?php

namespace App\Console\Commands;

use App\Services\ScholarshipVoucherService;
use Illuminate\Console\Command;

class BackfillScholarshipVoucherIssues extends Command
{
    protected $signature = 'scholarship:vouchers:backfill';

    protected $description = 'Bridge existing scholarship vouchers into the additive issuance history ledger.';

    public function handle(ScholarshipVoucherService $voucherService): int
    {
        $created = $voucherService->backfillLegacyIssues();
        $this->info("Backfilled {$created} legacy voucher issue(s).");

        return self::SUCCESS;
    }
}
