<?php

namespace App\Events;

use App\Models\RenewalRequest;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class RenewalReversed implements ShouldDispatchAfterCommit
{
    public function __construct(
        public RenewalRequest $request,
        public User $student,
        public string $reason,
    ) {}
}
