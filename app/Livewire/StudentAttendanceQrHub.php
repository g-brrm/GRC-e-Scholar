<?php

namespace App\Livewire;

use App\Livewire\Concerns\AuthorizesStudentAccess;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Attendance & QR')]
class StudentAttendanceQrHub extends Component
{
    use AuthorizesStudentAccess;

    #[Url(as: 'tab', history: true)]
    public string $tab = 'qr';

    /** @var array<int, string> */
    private const VALID_TABS = ['qr', 'logs'];

    public function mount(): void
    {
        $this->authorizeStudentAccess();

        if (! in_array($this->tab, self::VALID_TABS, true)) {
            $this->tab = 'qr';
        }
    }

    public function selectTab(string $tab): void
    {
        if (in_array($tab, self::VALID_TABS, true)) {
            $this->tab = $tab;
        }
    }

    public function render()
    {
        return view('livewire.student-attendance-qr-hub');
    }
}
