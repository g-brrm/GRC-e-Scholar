<?php

namespace App\Livewire\Concerns;

trait AuthorizesStudentAccess
{
    protected function authorizeStudentAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('student') && auth()->user()?->can('portal.student.access'), 403);
    }
}
