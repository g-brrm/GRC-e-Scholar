<?php

namespace App\Livewire;

use App\Livewire\Concerns\AuthorizesStudentAccess;
use App\Models\AcademicTerm;
use Livewire\Component;

abstract class StudentBaseComponent extends Component
{
    use AuthorizesStudentAccess;

    public string $currentTermLabel = '';

    public bool $embedded = false;

    public function mount(): void
    {
        $this->authorizeStudentAccess();
        $this->currentTermLabel = AcademicTerm::active()?->label ?? 'No Active Term';
    }

    abstract public function render();
}
