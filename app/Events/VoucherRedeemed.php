<?php

namespace App\Events;

use App\Models\ScholarshipVoucher;
use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class VoucherRedeemed implements ShouldDispatchAfterCommit
{
    public function __construct(
        public ScholarshipVoucher|ScholarshipVoucherIssue $voucher,
        public User $student,
    ) {}
}
