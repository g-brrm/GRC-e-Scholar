<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Attendance Terminals')]
class AttendanceTerminals extends Component
{
    public function render(): View
    {
        return view('livewire.attendance-terminals');
    }
}
