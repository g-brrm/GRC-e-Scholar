<?php

namespace App\Console\Commands;

use App\Services\ScholarshipAutomationService;
use Illuminate\Console\Command;

class AutoApproveReadyRenewalsCommand extends Command
{
    protected $signature = 'scholarship:auto-approve-ready';

    protected $description = 'Disabled: Renewal requests require manual approval before voucher issuance.';

    public function handle(): int
    {
        $this->info('Renewal auto-approval is disabled: Renewal requests require manual approval before voucher issuance.');

        return self::SUCCESS;
    }
}
