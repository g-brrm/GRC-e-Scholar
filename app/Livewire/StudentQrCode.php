<?php

namespace App\Livewire;

use App\Livewire\Concerns\AuthorizesStudentAccess;
use App\Services\UserQrCodeService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('My QR Code')]
class StudentQrCode extends Component
{
    use AuthorizesStudentAccess;

    #[Locked]
    public string $qrSvg = '';

    public function mount(UserQrCodeService $userQrCodeService): void
    {
        $this->authorizeStudentAccess();
        $this->qrSvg = $userQrCodeService->svgForUser(auth()->user(), 240);
    }

    public function render(): View
    {
        $this->authorizeStudentAccess();

        return view('livewire.student-qr-code', [
            'student' => auth()->user(),
        ]);
    }
}
