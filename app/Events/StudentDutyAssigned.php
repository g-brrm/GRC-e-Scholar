<?php

namespace App\Events;

use App\Models\StudentDutyAssignment;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class StudentDutyAssigned implements ShouldDispatchAfterCommit
{
    public function __construct(
        public StudentDutyAssignment $assignment,
        public User $student,
    ) {}
}
