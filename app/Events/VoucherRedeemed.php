<?php

namespace App\Events;

use App\Models\ScholarshipVoucher;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class VoucherRedeemed implements ShouldDispatchAfterCommit
{
    public function __construct(
        public ScholarshipVoucher $voucher,
        public User $student,
    ) {}
}
