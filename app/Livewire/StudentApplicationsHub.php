<?php

namespace App\Livewire;

use App\Livewire\Concerns\AuthorizesStudentAccess;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Applications')]
class StudentApplicationsHub extends Component
{
    use AuthorizesStudentAccess;

    #[Url(as: 'tab', history: true)]
    public string $tab = 'updating';

    /** @var array<int, string> */
    private const VALID_TABS = ['updating', 'renewal'];

    public function mount(): void
    {
        $this->authorizeStudentAccess();

        if (! in_array($this->tab, self::VALID_TABS, true)) {
            $this->tab = 'updating';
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
        return view('livewire.student-applications-hub');
    }
}
