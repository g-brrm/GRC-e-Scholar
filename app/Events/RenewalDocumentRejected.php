<?php

namespace App\Events;

use App\Models\RenewalDocument;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class RenewalDocumentRejected implements ShouldDispatchAfterCommit
{
    public function __construct(
        public RenewalDocument $document,
        public User $student,
        public string $reason,
    ) {}
}
