<?php

namespace App\Console\Commands;

use App\Services\ScholarshipVoucherService;
use Illuminate\Console\Command;

class ExpireScholarshipVouchers extends Command
{
    protected $signature = 'scholarship:vouchers:expire';

    protected $description = 'Mark due scholarship voucher issues as expired and record each transition.';

    public function handle(ScholarshipVoucherService $voucherService): int
    {
        $expired = $voucherService->expireDue();
        $this->info("Expired {$expired} scholarship voucher issue(s).");

        return self::SUCCESS;
    }
}
