<?php

namespace App\Events;

use App\Models\UpdatingApplication;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class UpdatingApproved implements ShouldDispatchAfterCommit
{
    public function __construct(
        public UpdatingApplication $application,
        public User $student,
    ) {}
}
